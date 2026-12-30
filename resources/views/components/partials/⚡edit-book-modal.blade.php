<?php

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    const LOCAL_STORAGE_FOLDER = 'images/';

    public bool $show = false;

    #[Locked]
    public ?int $bookId = null;

    #[Locked]
    public string $currentPhoto = ''; // uploaded filename already saved

    public string $title = '';
    public string $author = '';
    public $year_published = '';
    public $pages = '';
    public array $genreIds = [];
    public string $status = 'Currently Reading';
    public ?int $rating = null;
    public $date_started = '';
    public $date_finished = '';
    public string $photo_url = '';
    public $upload = null;
    public string $notes = '';

    public bool $isBookOfTheYear = false;

    #[Computed]
    public function genres(): array
    {
        return Genre::orderBy('name')->get(['id', 'name'])->toArray();
    }

    // Only finds books that belong to you
    private function findBook(int $id): Book
    {
        return Book::where('user_id', Auth::id())->findOrFail($id);
    }

    #[On('edit-book-modal')]
    public function edit(int $id): void
    {
        $this->close(); // clear the previous book

        // mount() runs only once, edit() uses #[On]: it runs every time you click.
        $books = Book::where('user_id', Auth::id());
        $book = $books->findOrFail($id);

        $this->bookId         = $book->id;
        $this->title          = $book->title;
        $this->author         = $book->author;
        $this->year_published = $book->year_published ?? '';
        $this->pages          = $book->pages ?? '';
        $this->status         = $book->status;
        $this->rating         = $book->rating ? (int) $book->rating : null;
        $this->date_started   = $book->date_started ? date('Y-m-d', strtotime($book->date_started)) : '';
        $this->date_finished  = $book->date_finished ? date('Y-m-d', strtotime($book->date_finished)) : '';
        $this->notes          = $book->notes ?? '';

        foreach ($book->bookGenres as $bookGenre) {
            $this->genreIds[] = (int) $bookGenre->genre_id;
        }

        if (str_starts_with($book->photo ?? '', 'http')) {
            $this->photo_url = $book->photo;
        } else {
            $this->currentPhoto = $book->photo ?? '';
        }

        $this->isBookOfTheYear = (bool) $book->is_book_of_the_year;
        $this->show = true;
    }

    #[Computed]
    public function takenBy()
    {
        if (! $this->date_finished) {
            return null;
        }

        return Book::where('user_id', Auth::id())
                    ->where('id', '!=', $this->bookId)
                    ->where('is_book_of_the_year', true)
                    ->whereYear('date_finished', date('Y', strtotime($this->date_finished)))
                    ->value('title');
    }

    public function close(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function removePhoto(): void
    {
        $this->currentPhoto = '';
    }

    public function updatedUpload(): void
    {
        try {
            $this->validateOnly('upload', ['upload' => 'mimes:jpeg,jpg,png,gif|max:1048']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->upload = null;

            throw $e;
        }
    }

    public function update()
    {
        # 1. Validate all form data
        $this->validate([
            'title'          => 'required|string|max:255',
            'author'         => 'required|string|max:255',
            'year_published' => 'nullable|integer|max:'.now()->year,
            'pages'          => 'nullable|integer|min:1|max:20000',
            'genreIds'       => 'required|array',
            'genreIds.*'     => 'exists:genres,id',
            'status'         => ['required', Rule::in(['Want to Read', 'Currently Reading', 'Completed', 'DNF'])],
            'rating'         => 'nullable|integer|between:1,5',
            'date_started'   => 'nullable|date',
            'date_finished'  => $this->date_started ? 'nullable|date|after_or_equal:date_started' : 'nullable|date',
            'photo_url'      => 'nullable|url|max:2048',
            'upload'         => 'nullable|mimes:jpeg,jpg,png,gif|max:1048',
            'notes'          => 'nullable|string|max:5000',
        ]);

        # 2. Update the book
        $book = $this->findBook($this->bookId);
        $oldPhoto = $book->photo;

        $book->title          = $this->title;
        $book->author         = $this->author;
        $book->year_published = $this->year_published ?: null;
        $book->pages          = $this->pages ?: null;
        $book->status         = $this->status;
        $book->rating         = $this->rating;
        $book->date_started   = $this->date_started ?: null;
        $book->date_finished  = $this->date_finished ?: null;
        $book->notes          = $this->notes ?: null;
        $book->photo          = $this->upload
                                    ? $this->saveImage($this->upload)
                                    : ($this->photo_url ?: ($this->currentPhoto ?: null));
        $book->is_book_of_the_year = $this->isBookOfTheYear
                                && $this->status === 'Completed'
                                && $this->date_finished
                                && ! $this->takenBy;
        $book->save();

        if ($oldPhoto !== $book->photo) {
            $this->deleteImage($oldPhoto);
        }

        # 3. Replace the genres in the book_genre table
        $book->bookGenres()->delete();
        $book_genre = [];

        foreach ($this->genreIds as $genre_id) {
            $book_genre[] = ['genre_id' => $genre_id];
        }
        $book->bookGenres()->createMany($book_genre);

        # 4. Refresh the dashboard and show a message
        $this->dispatch('book-saved');
        $this->dispatch('toast', message: 'Updated "'.$book->title.'" in your library.');
        $this->close();
    }

    public function destroy()
    {
        $book = $this->findBook($this->bookId);

        $this->deleteImage($book->photo);
        $book->bookGenres()->delete();
        $book->delete();

        $this->dispatch('book-saved');
        $this->dispatch('toast', message: 'Removed "'.$book->title.'" from library.');
        $this->close();
    }

    private function saveImage($image)
    {
        # 1. Change the name of the image to CURRENT TIME to avoid overwriting.
        $image_name = time().'.'.$image->extension();

        # 2. Save the image to storage/app/public/images/
        $image->storeAs(self::LOCAL_STORAGE_FOLDER, $image_name, 'public');

        return $image_name;
    }

    private function deleteImage($image)
    {
        // nothing to delete if there's no photo or it's a URL
        if (! $image || str_starts_with($image, 'http')) {
            return;
        }

        $image_path = self::LOCAL_STORAGE_FOLDER . $image;

        if (Storage::disk('public')->exists($image_path)) {
            Storage::disk('public')->delete($image_path);
        }
    }
};
?>

<div>
    @if ($show)
        @php
            $label = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-muted';
            $input = 'w-full rounded-xl border border-sand bg-white px-3 py-2 text-sm';
            $error = 'mt-1 text-xs text-red-700';

            $preview = match (true) {
                $upload && $upload->isPreviewable() => $upload->temporaryUrl(),
                (bool) filter_var($photo_url, FILTER_VALIDATE_URL) => $photo_url,
                (bool) $currentPhoto => asset('storage/images/'.$currentPhoto),
                default => null,
            };
        @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             x-data x-on:keydown.escape.window="$wire.close()">
            <div role="dialog" aria-modal="true" aria-labelledby="edit-book-title"
                 class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-paper text-ink shadow-xl">

                <div class="flex items-center justify-between border-b border-hairline px-6 py-4">
                    <div>
                        <h2 id="edit-book-title" class="font-editorial text-xl font-bold">Edit Book Details</h2>
                        <p class="text-xs text-muted">Record details, dates, rating, and personal thoughts</p>
                    </div>
                    <button type="button" wire:click="close" aria-label="Close" class="cursor-pointer text-muted hover:text-ink">
                        <x-heroicon-o-x-mark class="size-5" />
                    </button>
                </div>

                <form wire:submit="update" class="grid overflow-y-auto md:grid-cols-[2fr_3fr]">
                    {{-- Left: cover --}}
                    <div class="space-y-4 border-hairline p-6 md:border-r">
                        <div class="mx-auto flex h-[270px] w-[190px] items-center justify-center overflow-hidden rounded-[20px] border border-sand bg-cream">
                            @if ($preview)
                                <img src="{{ $preview }}" alt="Cover preview" class="size-full object-cover">
                            @else
                                <x-heroicon-o-photo class="size-12 text-muted" />
                            @endif
                        </div>

                        <div>
                            <label for="edit_photo_url" class="{{ $label }}">Cover Photo URL</label>
                            <input id="edit_photo_url" type="url" wire:model.live.debounce.500ms="photo_url" placeholder="https://..." class="{{ $input }}">
                            @error('photo_url') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="text-center">
                            <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-terracotta underline focus-within:outline-2">
                                <x-heroicon-o-arrow-up-tray class="size-4" />
                                Upload local photo
                                <input type="file" wire:model="upload" accept=".jpg,.jpeg,.png,.gif" class="sr-only">
                            </label>
                            <p wire:loading wire:target="upload" class="text-xs text-muted">Uploading...</p>

                            @if ($upload)
                                <button type="button" wire:click="$set('upload', null)" class="mt-1 block w-full cursor-pointer text-xs text-muted">
                                    Remove uploaded photo
                                </button>
                            @elseif ($currentPhoto)
                                <button type="button" wire:click="removePhoto" class="mt-1 block w-full cursor-pointer text-xs text-muted">
                                    Remove current photo
                                </button>
                            @endif
                            @error('upload') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Right: details --}}
                    <div class="space-y-4 p-6">
                        <div>
                            <label for="edit_title" class="{{ $label }}">Book Title</label>
                            <input id="edit_title" type="text" wire:model="title" required class="{{ $input }}">
                            @error('title') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="edit_author" class="{{ $label }}">Author</label>
                            <input id="edit_author" type="text" wire:model="author" required class="{{ $input }}">
                            @error('author') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="edit_year" class="{{ $label }}">Year Published</label>
                                <input id="edit_year" type="number" wire:model="year_published" class="{{ $input }}">
                                @error('year_published') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="edit_pages" class="{{ $label }}">Number of Pages</label>
                                <input id="edit_pages" type="number" min="1" wire:model="pages" class="{{ $input }}">
                                @error('pages') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        {{-- Genre multi-select --}}
                        <div>
                            <span class="{{ $label }}">Genres</span>
                            <div wire:ignore class="relative"
                                 x-data="{
                                    open: false,
                                    search: '',
                                    genres: @js($this->genres),
                                    get results() {
                                        return this.genres.filter(g => ! $wire.genreIds.includes(g.id)
                                            && g.name.toLowerCase().includes(this.search.toLowerCase()));
                                    },
                                    name(id) { return this.genres.find(g => g.id === id)?.name; },
                                    add(genre) {
                                        if (! genre) return;
                                        $wire.genreIds = [...$wire.genreIds, genre.id];
                                        this.search = '';
                                    },
                                    remove(id) { $wire.genreIds = $wire.genreIds.filter(i => i !== id); },
                                 }"
                                 x-on:click.outside="open = false">
                                <div class="{{ $input }} flex flex-wrap items-center gap-1">
                                    <template x-for="id in $wire.genreIds" :key="id">
                                        <span class="flex items-center gap-1 rounded-full bg-cream px-2 py-0.5 text-xs">
                                            <span x-text="name(id)"></span>
                                            <button type="button" x-on:click="remove(id)" x-bind:aria-label="'Remove ' + name(id)" class="cursor-pointer">&times;</button>
                                        </span>
                                    </template>

                                    <input type="text" x-model="search" aria-label="Search genres"
                                           placeholder="Search or select genres..."
                                           class="min-w-32 flex-1 bg-transparent outline-none"
                                           x-on:focus="open = true"
                                           x-on:click="open = true"
                                           x-on:input="open = true"
                                           x-on:keydown.enter.prevent="if (open) add(results[0])"
                                           x-on:keydown.tab="open = false"
                                           x-on:keydown.escape="if (open) { $event.stopPropagation(); open = false }"
                                           x-on:keydown.backspace="if (search === '') remove($wire.genreIds.at(-1))">

                                    <x-heroicon-o-chevron-down class="size-4 text-muted" />
                                </div>

                                <ul x-show="open" x-cloak class="absolute z-10 mt-1 max-h-44 w-full overflow-y-auto rounded-xl border border-sand bg-white p-1 text-sm shadow-lg">
                                    <template x-for="genre in results" :key="genre.id">
                                        <li>
                                            <button type="button" x-on:click.stop="add(genre)" x-text="genre.name"
                                                    class="w-full cursor-pointer rounded-lg px-3 py-1.5 text-left hover:bg-cream"></button>
                                        </li>
                                    </template>
                                    <li x-show="results.length === 0" class="px-3 py-1.5 text-muted">No genres found</li>
                                </ul>
                            </div>
                            @error('genreIds') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            @error('genreIds.*') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="edit_status" class="{{ $label }}">Reading Status</label>
                                <select id="edit_status" wire:model="status" class="{{ $input }}">
                                    <option>Want to Read</option>
                                    <option>Currently Reading</option>
                                    <option>Completed</option>
                                    <option>DNF</option>
                                </select>
                            </div>
                            <div>
                                <span class="{{ $label }}">Your Rating (1–5 Stars)</span>
                                <div x-data class="{{ $input }} flex items-center gap-1">
                                    @foreach (range(1, 5) as $star)
                                        <button type="button" aria-label="Rate {{ $star }} of 5"
                                                x-on:click="$wire.rating = {{ $star }}"
                                                x-bind:class="$wire.rating >= {{ $star }} ? 'text-amberwarm' : 'text-sand'"
                                                class="cursor-pointer">
                                            <x-heroicon-s-star class="size-5" />
                                        </button>
                                    @endforeach
                                    <button type="button" x-on:click="$wire.rating = null" class="ml-auto cursor-pointer text-xs text-muted">Clear</button>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="edit_started" class="{{ $label }}">Date Started</label>
                                <input id="edit_started" type="date" wire:model="date_started" class="{{ $input }}">
                                @error('date_started') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="edit_finished" class="{{ $label }}">Date Finished <span class="font-normal normal-case">(Wrapped Year)</span></label>
                                <input id="edit_finished" type="date" wire:model="date_finished" class="{{ $input }}">
                                @error('date_finished') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @php
                            $canPick = $status === 'Completed' && $date_finished && ! $this->takenBy;
                        @endphp

                        <div>
                            <label class="flex items-center justify-between gap-3 rounded-xl border border-sand bg-white px-3 py-2 {{ $canPick ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}">
                                <span class="flex items-center gap-2 text-sm font-semibold">
                                    <x-heroicon-s-sparkles class="size-4 text-yellow-500" />
                                    Book of the Year
                                </span>

                                @if ($canPick)
                                    <input type="checkbox" wire:key="boty-on" wire:model="isBookOfTheYear" class="peer sr-only">
                                @else
                                    <input type="checkbox" wire:key="boty-off" disabled class="peer sr-only">
                                @endif

                                <span class="relative h-5 w-9 rounded-full bg-sand transition after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-white after:transition peer-checked:bg-sage peer-checked:after:translate-x-4 peer-focus-visible:ring-2 peer-focus-visible:ring-sage"></span>
                            </label>

                            @if ($this->takenBy)
                                <p class="mt-1 text-xs text-muted">"{{ $this->takenBy }}" is already your Book of the Year. Turn it off there first.</p>
                            @elseif (! $canPick)
                                <p class="mt-1 text-xs text-muted">Only a completed book with a finish date can be picked.</p>
                            @endif
                        </div>

                        <div>
                            <label for="edit_notes" class="{{ $label }}">Personal Notes &amp; Favorite Quote</label>
                            <textarea id="edit_notes" rows="4" wire:model="notes" class="{{ $input }} font-notes"></textarea>
                            @error('notes') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-hairline pt-4">
                            <button type="button" wire:click="destroy" wire:confirm="Delete this book?"
                                    class="mr-auto cursor-pointer rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-700">
                                Delete Book
                            </button>
                            <button type="button" wire:click="close" class="cursor-pointer rounded-xl bg-cream px-4 py-2 text-sm font-semibold">Cancel</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="update, upload"
                                    class="cursor-pointer rounded-xl bg-charcoal px-4 py-2 text-sm font-semibold text-paper disabled:opacity-60">
                                Save to Library
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>