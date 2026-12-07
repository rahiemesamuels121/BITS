<div class="gpa-carousel">
    <div class="gpa-carousel-photos">
        @foreach ($slides as $slide)
            <img src="{{ asset($slide['image']) }}" alt="{{ $slide['alt'] }}" id="gpa-slide-image-{{ $loop->index }}" width="1448" height="1086" @if($loop->first) fetchpriority="high" @endif aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
        @endforeach
    </div>
    <div class="gpa-carousel-overlay" aria-hidden="true"></div>
</div>
