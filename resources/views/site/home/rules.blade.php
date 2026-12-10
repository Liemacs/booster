{{-- Regulile clare: pătrățelul se aprinde portocaliu la hover. --}}
<section class="rules container" aria-labelledby="rules-title">
    <x-site.section-head id="rules-title" :eyebrow="$page->text('rules.eyebrow')" :title="$page->text('rules.title')" />
    <div class="rules__grid">
        @foreach ($page->rows('rules.items') as $rule)
            <x-site.rule :icon="$rule['icon'] ?? null" :icon-slot="\App\Site\VisualEdit::rowSlot($rule, 'icon')" :title="$rule['title'] ?? ''" :text="$rule['text'] ?? null" />
        @endforeach
    </div>
</section>
