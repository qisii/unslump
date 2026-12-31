<?php

use App\Models\Book;
use App\Models\BookGenre;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    use WithPagination;

    public ?int $selectedYear = null; // you already have this
    public string $view = 'summary';  // 'summary' or 'details'

    public function back()
    {
        $this->reset('selectedYear', 'view');
        $this->resetPage('genrePage');
    }

    #[Computed]
    public function years()
    {
        return Book::with('bookGenres.genre')
            ->where('user_id', Auth::id())
            ->where('status', 'Completed')
            ->whereNotNull('date_finished')
            ->get()
            ->groupBy(fn ($book) => date('Y', strtotime($book->date_finished)))
            ->sortKeysDesc()
            ->map(fn ($books) => [
                'books'    => $books->count(),
                'pages'    => $books->sum('pages'),
                'topGenre' => $books->flatMap->bookGenres
                                    ->countBy(fn ($bookGenre) => $bookGenre->genre->name)
                                    ->sortDesc()
                                    ->keys()
                                    ->first() ?? '—',
            ]);
    }

    // [background, accent text, badge, tagline]
    // [background, accent text, badge]
    public function theme($year): array
    {
        $themes = [
            ['from-violet-950 via-slate-900 to-slate-950', 'text-violet-300', 'bg-violet-400/20 text-violet-200'],
            ['from-amber-900 via-stone-900 to-stone-950', 'text-amber-300', 'bg-amber-400/20 text-amber-200'],
            ['from-emerald-950 via-teal-950 to-stone-950', 'text-emerald-300', 'bg-emerald-400/20 text-emerald-200'],
            ['from-indigo-950 via-slate-900 to-slate-950', 'text-indigo-300', 'bg-indigo-400/20 text-indigo-200'],
            ['from-rose-950 via-stone-900 to-stone-950', 'text-rose-300', 'bg-rose-400/20 text-rose-200'],
            ['from-sky-950 via-slate-900 to-slate-950', 'text-sky-300', 'bg-sky-400/20 text-sky-200'],
        ];

        return $themes[((2026 - $year) % 6 + 6) % 6];
    }   

    public function tagline(string $genre): string
    {
        return match ($genre) {
            'Literary Fiction'      => 'A Year of Quiet, Beautiful Sentences',
            'Historical Fiction'    => 'Living Through Other Centuries',
            'Romance'               => 'A Year of Swoons and Slow Burns',
            'Mystery'               => 'Following Every Last Clue',
            'Thriller/Suspense'     => 'One More Chapter Past Midnight',
            'Crime'                 => 'Deep in the Case Files',
            'Fantasy'               => 'Wandering Through Enchanted Realms',
            'Science Fiction'       => 'Charting Distant Futures',
            'Horror'                => 'Reading With the Lights On',
            'Adventure'             => 'Off the Edge of the Map',
            'Contemporary Fiction'  => 'Stories From the Here and Now',
            'Dystopian'             => 'Surviving Worlds Gone Wrong',
            'Humor'                 => 'A Year of Laughing Out Loud',
            'Young Adult'           => 'Coming of Age, Again and Again',
            'Graphic Novels/Comics' => 'A Year Told in Panels',
            'Biography'             => 'Walking in Remarkable Shoes',
            'History'               => 'Echoes From the Past',
            'Self-Help'             => 'Growing One Chapter at a Time',
            'True Crime'            => 'The Truth Behind the Headlines',
            'Science'               => 'The Year of Curious Minds',
            'Philosophy'            => 'Sitting With the Big Questions',
            'Chinese Fantasy'       => 'Cultivating Through Immortal Realms',
            'Korean Fantasy'        => 'Leveling Up Between Worlds',
            'Classics'              => 'In Conversation With the Greats',
            default                 => 'A Year in Pages',
        };
    }

    #[Computed]
    public function summary()
    {
        $books = Book::with('bookGenres.genre')
                    ->where('user_id', Auth::id())
                    ->where('status', 'Completed')
                    ->whereYear('date_finished', $this->selectedYear)
                    ->get();

        return [
            'count'   => $books->count(),
            'pages'   => $books->sum('pages'),
            'genre'   => $books->flatMap->bookGenres
                            ->countBy(fn ($bookGenre) => $bookGenre->genre->name)
                            ->sortDesc()->keys()->first() ?? '—',
            'rating'  => number_format((float) $books->whereNotNull('rating')->avg('rating'), 2), // only coount books with ratings
            'longest' => $books->sortByDesc('pages')->first(),
            // highest rating, then most recently finished
            'top' => $books->firstWhere('is_book_of_the_year', true)
            ?? $books->sortBy([['rating', 'desc'], ['date_finished', 'desc']])->first(),
        ];
    }

    #[Computed]
    public function breakdown()
    {
        $books = Book::with('bookGenres.genre') // still used by the archive list
                    ->where('user_id', Auth::id())
                    ->where('status', 'Completed')
                    ->whereYear('date_finished', $this->selectedYear)
                    ->orderBy('date_finished')
                    ->get();

        // count the books finished in each month
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthBooks = [];

            foreach ($books as $book) {
                if (date('n', strtotime($book->date_finished)) == $month) {
                    $monthBooks[] = $book;
                }
            }

            $months[$month] = count($monthBooks);
        }

        $fastest = null;
        $fastestDays = null;

        foreach ($books as $book) {
            // fastest read
            if ($book->date_started) {
                $seconds = strtotime($book->date_finished) - strtotime($book->date_started);
                $days = max(1, round($seconds / 86400));

                if ($fastestDays === null || $days < $fastestDays) {
                    $fastest = $book;
                    $fastestDays = $days;
                }
            }
        }

        return [
            'books'       => $books,
            'months'      => $months,
            'fastest'     => $fastest,
            'fastestDays' => $fastestDays,
        ];
    }

    #[Computed]
    public function genreMix()
    {
        return BookGenre::with('genre')
                    ->selectRaw('genre_id, count(*) as total')
                    ->whereHas('book', function ($query) {
                        $query->where('user_id', Auth::id())
                            ->where('status', 'Completed')
                            ->whereYear('date_finished', $this->selectedYear);
                    })
                    ->groupBy('genre_id')
                    ->orderByDesc('total')
                    ->orderBy('genre_id')
                    ->paginate(5, ['*'], 'genrePage');
    }

    #[On('book-saved')]
    public function refreshWrapped(): void {}
};
?>

<div wire:poll.3s class="flex min-h-screen flex-col bg-paper text-ink">
    <livewire:partials.navbar />

    <main class="mx-auto w-full max-w-7xl flex-1 px-6 py-8">
        <div class="motion-safe:animate-fade-up">
            @if (! $selectedYear)
                <div wire:key="shelf" class="motion-safe:animate-fade-up">
                    @include('contents.year-shelf')
                </div>
            @else
                <div wire:key="year-detail" class="motion-safe:animate-fade-up">
                    <div class="mb-6 flex items-center justify-between">
                        <button type="button" wire:click="back" class="cursor-pointer text-sm text-muted hover:text-ink">
                            ← All Wrapped Years
                        </button>

                        <div class="flex gap-1 rounded-xl border border-sand bg-cream p-1 text-sm">
                            @foreach (['summary' => 'Summary Card', 'details' => 'Detailed Breakdown'] as $value => $label)
                                <button type="button" wire:click="$set('view', '{{ $value }}')"
                                        class="flex cursor-pointer items-center gap-2 rounded-lg px-4 py-1.5 {{ $view === $value ? 'bg-white font-semibold' : 'text-muted' }}">
                                    @if ($value === 'summary')
                                        <x-heroicon-s-sparkles class="size-4 text-yellow-500" />
                                    @else
                                        <x-heroicon-s-chart-bar class="size-4 text-sage" />
                                    @endif

                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div wire:key="view-{{ $view }}" class="motion-safe:animate-fade-up">
                        @if ($view === 'summary')
                            @include('contents.summary-card')
                        @else
                            @include('contents.detailed-breakdown')
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </main>

    @include('contents.footer')
    @include('contents.toast-message')

    <livewire:partials.book-modal />
</div>