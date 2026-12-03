@php
    use Illuminate\Support\Facades\Route;
    use Voodflow\Voodbuilder\Support\ArticleChannel;

    /** @var \Illuminate\Support\Collection|\Illuminate\Contracts\Pagination\Paginator|null $posts */
    $latestPosts = collect($posts ?? []);
@endphp

<section class="VPSection">
    <div class="VPSectionHeader">
        <h2 class="VPSectionTitle">{{ __('Latest news') }}</h2>
        @if (Route::has('blog.index'))
            <a href="{{ route('blog.index') }}" class="VPSectionLink">{{ __('View all') }} →</a>
        @endif
    </div>
    <div class="VPGrid">
        @if ($latestPosts->isEmpty())
            <p class="VPEmpty">{{ __('No news published yet.') }}</p>
        @else
            {{-- The card markup belongs to the article theme family (blog / news):
                 their partials are the only place that ships it. The inline component
                 this block used to call (`x-ink::post-card`) was never registered. --}}
            @include(ArticleChannel::inkPartial('post-list'), ['posts' => $latestPosts])
        @endif
    </div>
</section>
