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

        return $query->latest()->get();
    }

    #[Computed]
    public function genres()
    {
        return Genre::orderBy('name')->get();
    }

    #[On('book-saved')]
    // #[On('book-saved')] tells a Livewire component to listen for an event.
    // It lets components talk to each other. In your app, the modal and the dashboard are separate components, so the modal has to announce that it saved a book.
    public function refreshBooks(): void {}
};
?>

{{-- Life is available only in the present moment. - Thich Nhat Hanh --}}
<div class="min-h-screen bg-paper text-ink">
    <livewire:partials.navbar />

    <main class="mx-auto max-w-7xl px-6 py-8">
        @include('contents.search')
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->books as $book)
                @include('contents.book-card')
            @empty
                <p class="text-muted">No books yet. Log your first one!</p>
            @endforelse
        </div>

        <livewire:partials.book-modal />
    </main>
</div>