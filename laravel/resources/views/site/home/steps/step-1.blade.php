<span class="mini-card step1__memoji">
    <x-site.img name="creators/beard" :width="256" />
    <span class="mini-pill"><i></i>{{ __('front.process.online') }}</span>
</span>
<span class="step1__chat">
    <span class="step1__chat-title">{{ __('front.process.chat.title') }}</span>
    @foreach (__('front.process.chat.lines') as [$question, $answer])
        <span class="bubble">{{ $question }}</span>
        <span class="bubble bubble--answer">{{ $answer }} <x-site.img name="avatars/avatar-chat" :width="24" /></span>
    @endforeach
</span>
