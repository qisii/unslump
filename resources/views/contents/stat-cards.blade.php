<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-card :label="now()->year . ' Books Completed'"
                 :value="$this->stats['completedThisYear']"
                 :note="$this->stats['completedTotal'] . ' total across all years'"
                 dot="bg-sage" />

    <x-stat-card label="Total Pages Turned"
                 :value="number_format($this->stats['pages'])"
                 note="Across completed books"
                 dot="bg-terracotta" />

    {{-- <x-stat-card label="Currently Reading"
                 :value="$this->stats['reading']"
                 note="Active on your nightstand"
                 dot="bg-amberwarm" /> --}}
    <x-stat-card label="Want to Read"
             :value="$this->stats['wantToRead']"
             note="Waiting on your shelf"
             dot="bg-sky-500" />

    <x-stat-card label="Avg. Star Rating"
                 :value="$this->stats['rating']"
                 suffix="/ 5.0"
                 :note="'From ' . $this->stats['rated'] . ' rated reads'" />
</div>