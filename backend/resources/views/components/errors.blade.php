@props(['bag' => 'default'])
@if ($errors->getBag($bag)->any())
    <div class="notice notice-error" role="alert" tabindex="-1" data-focus>
        @if ($errors->getBag($bag)->count() === 1)
            {{ $errors->getBag($bag)->first() }}
        @else
            <p>Revisa estos campos:</p>
            <ul>
                @foreach ($errors->getBag($bag)->keys() as $key)
                    <li><a href="#{{ $key }}">{{ $errors->getBag($bag)->first($key) }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
