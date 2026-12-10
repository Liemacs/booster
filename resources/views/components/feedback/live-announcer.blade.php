{{--
    Live announcer — the page's screen-reader voice, rendered once by the
    layouts. Anything can speak through it:

      PHP (Livewire):  $this->announce('3 users archived');      (InteractsWithFocus)
                       $this->focusOn('user-table', fallback: 'content');
      JavaScript:      Dashboard.announce('Copied', { assertive: false });
      Browser event:   window.dispatchEvent(new CustomEvent('dashboard:announce', { detail: { message } }))

    Polite messages wait for the reader to finish; assertive ones interrupt.
--}}
<div x-data="liveAnnouncer" class="sr-only">
    <div x-ref="polite" role="status" aria-live="polite" aria-atomic="true"></div>
    <div x-ref="assertive" role="alert" aria-live="assertive" aria-atomic="true"></div>
</div>
