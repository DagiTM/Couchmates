<x-app-layout>
    @if($title->poster_src)
        <img src="{{ $title->poster_src }}" alt="{{ $title->primaryTitle }}" width="200">
        <br>
    @endif

    <h1>{{ $title->primaryTitle }}</h1>

    @if($title->originalTitle !== $title->primaryTitle)
        Original title: {{ $title->originalTitle }}
        <br>
    @endif

    {{ $title->titleType === 'tv' ? 'TV Show' : 'Movie' }}
    @if($title->startYear) | {{ $title->startYear }} @endif
    @if($title->runtimeMinutes) | {{ $title->runtimeMinutes }} min @endif
    <br>

    @if($title->rating)
        Rating: {{ $title->rating->averageRating }} / 10 ({{ number_format($title->rating->numVotes) }} votes)
        <br>
    @endif

    @if($title->genres->isNotEmpty())
        Genres: {{ $title->genres->pluck('name')->join(', ') }}
        <br>
    @endif

    @if($title->trailer_url)
        <a href="{{ $title->trailer_url }}" target="_blank" rel="noopener">Watch trailer</a>
        <br>
    @endif

    <br>
    @if($title->plot)
        <h2>Plot</h2>
        <p>{{ $title->plot }}</p>
    @endif

    @php
        $cast = $credits->where('category', 'actor');
        $crew = $credits->where('category', '!=', 'actor');
    @endphp

    @if($cast->isNotEmpty())
        <h2>Cast</h2>
        @foreach($cast as $person)
            @if($person->photo_url)
                <img src="{{ config('services.tmdb.image_base') }}w185{{ $person->photo_url }}"
                     alt="{{ $person->primaryName }}" width="60">
            @endif
            {{ $person->primaryName }}
            @if($person->characters) as {{ $person->characters }} @endif
            <br>
        @endforeach
    @endif

    @if($crew->isNotEmpty())
        <h2>Crew</h2>
        @foreach($crew as $person)
            {{ $person->primaryName }} ({{ $person->category }})
            <br>
        @endforeach
    @endif

    <br>
    <a href="{{ route('home') }}">Back to home</a>
</x-app-layout>
