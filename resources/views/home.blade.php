<x-app-layout>
    <form method="GET" action="{{ route('home') }}">
        <input type="search" name="needle" value="{{ request('needle') }}" placeholder="Search titles...">
        <button type="submit">Search</button>
    </form>

    @forelse($titles as $title)
        @if($title->poster_src)
            <a href="{{ route('titles.show', $title) }}">
                <img src="{{ $title->poster_src }}" alt="{{ $title->primaryTitle }}" width="100">
            </a>
        @endif
        <br>
        <a href="{{ route('titles.show', $title) }}">{{ $title->primaryTitle }}</a>
        @if($title->startYear)
            ({{ $title->startYear }})
        @endif
        <br><br>
    @empty
        No titles found.
    @endforelse

    {{ $titles->links() }}
</x-app-layout>
