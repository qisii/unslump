<?php

use Livewire\Component;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;


new class extends Component
{
    public string $search = '';
    public string $status = '';
    public string $genre = '';

    #[Computed]
    // With #[Computed], you can use $this->books like a property.
    public function books(){
        $query = Book::where('user_id', Auth::id())
                ->where(function ($q) {
                    $q->where('title', 'like', '%'.$this->search.'%')
                      ->orWhere('author', 'like', '%'.$this->search.'%');
                });

        if ($this->status) {
            $query->where('status', $this->status);
        }

        if ($this->genre) {
            // "only books that have this genre",
            $query->whereHas('bookGenres', function ($q) {
                $q->where('genre_id', $this->genre);
            });
        }

        return $query->orderBy('title')->get();
    }

    #[Computed]
    public function genres()
    {
        return Genre::orderBy('name')->get();
    }

    #[Computed]
    public function stats()
    {
        $books = Book::where('user_id', Auth::id())->get();
        $completed = $books->where('status', 'Completed');
        $rated = $books->whereNotNull('rating');

        return [
            'completedThisYear' => Book::where('user_id', Auth::id())
                                        ->where('status', 'Completed')
                                        ->whereYear('date_finished', now()->year)
                                        ->count(),
            'completedTotal'    => $completed->count(),
            'pages'             => $completed->sum('pages'),
            // 'reading'           => $books->where('status', 'Currently Reading')->count(),
            'wantToRead'        => $books->where('status', 'Want to Read')->count(),
            'rating'            => number_format($rated->avg('rating'), 2), // including all statuses
            'rated'             => $rated->count(),
        ];
    }

    #[On('book-saved')]
    // #[On('book-saved')] tells a Livewire component to listen for an event.
    // It lets components talk to each other. In your app, the modal and the dashboard are separate components, so the modal has to announce that it saved a book.
    public function refreshBooks(): void {}
};
?>

{{-- Life is available only in the present moment. - Thich Nhat Hanh --}}
{{-- <div class="min-h-screen bg-paper text-ink"> --}}
{{-- Keep it at the bottom when you have few books. --}}
<div wire:poll.3s class="flex min-h-screen flex-col bg-paper text-ink">
    <livewire:partials.navbar />

    {{-- <main class="mx-auto max-w-7xl px-6 py-8"> --}}
    <main class="mx-auto w-full max-w-7xl flex-1 px-6 py-8">
        <div class="motion-safe:animate-fade-up">
            {{-- Header --}}
            <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-terracotta">Personal Shelf</p>
                    <h1 class="font-editorial text-4xl font-bold my-1">My Library</h1>
                    <p class="text-sm text-muted">Track your {{ date('Y') }} reading journey, reflections, and progress.</p>
                </div>

                <livewire:partials.reading-goal />
            </div>

            @include('contents.stat-cards')

            @include('contents.search')
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($this->books as $book)
                    @include('contents.book-card')
                @empty
                    <p class="text-muted">No books yet. Log your first one!</p>
                @endforelse
            </div>

            <livewire:partials.book-modal />
            <livewire:partials.edit-book-modal />
        </div>
    </main>

    @include('contents.footer')
    @include('contents.toast-message')
</div>