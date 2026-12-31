<?php

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    const LOCAL_STORAGE_FOLDER = 'images/'; // folder path where the images will be stored

    public bool $show = false;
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
    

    #[Computed]
    public function genres(): array
    {
        return Genre::orderBy('name')->get(['id', 'name'])->toArray();
    }

    #[On('open-book-modal')]
    // Yes, #[On] is an event listener, much like JavaScript's addEventListener. dispatch() sends the event, and #[On] waits for it.
    public function open(): void
    {
        $this->resetForm();
        $this->date_started = now()->toDateString();
        $this->show = true;
    }

    public function close(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset();
        $this->resetValidation();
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

    public function store()
    {
        
        # 1. Validate all form data
        $this->validate([
            'title'          => 'required|string|max:255',
            'author'         => 'required|string|max:255',
            'year_published' => 'nullable|integer|max:'.now()->year,
            'pages'          => 'nullable|integer|min:1|max:20000',
            'genreIds'       => 'required|array', // number of selected genres
            'genreIds.*'     => 'exists:genres,id',
            'status'         => ['required', Rule::in(['Want to Read', 'Currently Reading', 'Completed', 'DNF'])],
            'rating'         => 'nullable|integer|between:1,5',
            'date_started'   => 'nullable|date',
            'date_finished'  => 'nullable|date|after_or_equal:date_started',
            'photo_url'      => 'nullable|url|max:2048',
            'upload'         => 'nullable|mimes:jpeg,jpg,png,gif|max:1048',
            'notes'          => 'nullable|string|max:5000',
        ]);

        # 2. Save the book
        $book = new Book;
        $book->user_id        = Auth::id();
        $book->title          = $this->title;
        $book->author         = $this->author;
        $book->year_published = $this->year_published ?: null;
        $book->pages          = $this->pages ?: null;
        $book->status         = $this->status;
        $book->rating         = $this->rating;
        $book->date_started   = $this->date_started ?: null;
        $book->date_finished  = $this->date_finished ?: null;
        $book->photo          = $this->photo_url ?: null;
        $book->notes          = $this->notes ?: null;

        // An uploaded photo takes priority over the URL
        if ($this->upload) {
            $book->photo = $this->saveImage($this->upload);
        }

        $book->save();

        # 3. Save the genres to the book_genre table
        $book_genre = [];

        foreach ($this->genreIds as $genre_id) {
            $book_genre[] = ['genre_id' => $genre_id];
        }

        $book->bookGenres()->createMany($book_genre);

        # 4. Go back to the dashboard
        // return $this->redirect()->route('dashboard');

        // Send signal to book cards
        $this->dispatch('book-saved');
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
                default => null,
            };
        @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             x-data x-on:keydown.escape.window="$wire.close()">
            <div role="dialog" aria-modal="true" aria-labelledby="book-modal-title"
                 class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-paper text-ink shadow-xl">

                <div class="flex items-center justify-between border-b border-hairline px-6 py-4">
                    <div>
                        <h2 id="book-modal-title" class="font-editorial text-xl font-bold">Log a New Book</h2>
                        <p class="text-xs text-muted">Record details, dates, rating, and personal thoughts</p>
                    </div>
                    <button type="button" wire:click="close" aria-label="Close" class="cursor-pointer text-muted hover:text-ink">
                        <x-heroicon-o-x-mark class="size-5" />
                    </button>
                </div>

                <form wire:submit="store" class="grid overflow-y-auto md:grid-cols-[2fr_3fr]">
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
                            <label for="photo_url" class="{{ $label }}">Cover Photo URL</label>
                            <input id="photo_url" type="url" wire:model.live.debounce.500ms="photo_url" placeholder="https://..." class="{{ $input }}">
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
                            @endif
                            @error('upload') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Right: details --}}
                    <div class="space-y-4 p-6">
                        <div>
                            <label for="title" class="{{ $label }}">Book Title</label>
                            <input id="title" type="text" wire:model="title" placeholder="e.g., Heartless" required class="{{ $input }}">
                            @error('title') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="author" class="{{ $label }}">Author</label>
                            <input id="author" type="text" wire:model="author" placeholder="e.g., Marissa Meyer" required class="{{ $input }}">
                            @error('author') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="year_published" class="{{ $label }}">Year Published</label>
                                <input id="year_published" type="number" wire:model="year_published" placeholder="2020" class="{{ $input }}">
                                @error('year_published') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="pages" class="{{ $label }}">Number of Pages</label>
                                <input id="pages" type="number" min="1" wire:model="pages" placeholder="272" class="{{ $input }}">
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
                                <label for="status" class="{{ $label }}">Reading Status</label>
                                <select id="status" wire:model="status" class="{{ $input }}">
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
                                                x-on:click="$wire.rating = $wire.rating === {{ $star }} ? null : {{ $star }}"
                                                x-bind:class="$wire.rating >= {{ $star }} ? 'text-amberwarm' : 'text-sand'"
                                                class="cursor-pointer">
                                            <x-heroicon-s-star class="size-5" />
                                        </button>
                                    @endforeach
                                    <span class="ml-auto text-xs text-muted" x-text="$wire.rating ? $wire.rating + ' / 5' : 'Unrated'"></span>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="date_started" class="{{ $label }}">Date Started</label>
                                <input id="date_started" type="date" wire:model="date_started" class="{{ $input }}">
                                @error('date_started') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="date_finished" class="{{ $label }}">Date Finished <span class="font-normal normal-case">(Wrapped Year)</span></label>
                                <input id="date_finished" type="date" wire:model="date_finished" class="{{ $input }}">
                                @error('date_finished') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="{{ $label }}">Personal Notes &amp; Favorite Quote</label>
                            <textarea id="notes" rows="4" wire:model="notes" placeholder="What lingered with you after closing the final page?" class="{{ $input }} font-notes"></textarea>
                            @error('notes') <p class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-3 border-t border-hairline pt-4">
                            <button type="button" wire:click="close" class="cursor-pointer rounded-xl bg-cream px-4 py-2 text-sm font-semibold">Cancel</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="store, upload"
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
