<article class="card metric-card">
    <div class="metric-avatar">
        <svg viewBox="0 0 800 800" aria-hidden="true">
            <circle cx="400" cy="400" r="333" fill="#199B7B"/>
            @switch($icon ?? 'amount')
                @case('success')
                    <path fill="#15715B" d="M358 491c-6 0-13-2-18-7l-50-50c-10-10-10-26 0-35s26-10 35 0l33 32 116-116c9-9 25-9 35 0s9 26 0 35L376 484c-5 5-11 7-18 7z"/>
                    @break
                @case('pending')
                    <path fill="#15715B" d="M400 458c14 0 25-11 25-25V267c0-14-11-25-25-25s-25 11-25 25v166c0 14 11 25 25 25zm31 63c-3-4-6-8-9-11s-7-5-11-7c-8-3-17-3-25 0-4 2-8 4-11 7s-6 7-8 11-3 8-3 13 1 9 3 13 5 8 8 11 7 5 11 7 9 3 14 3 9-1 14-3 8-4 11-7 6-7 8-11 3-8 3-13-1-9-3-13z"/>
                    @break
                @case('failure')
                    <path fill="none" stroke="#15715B" stroke-width="50" stroke-linecap="round" d="M310 310l180 180M490 310L310 490"/>
                    @break
                @case('store')
                    <path fill="none" stroke="#15715B" stroke-width="40" stroke-linecap="round" stroke-linejoin="round" d="M270 360l25-90h210l25 90M290 380v150h220V380M270 360h260M370 530v-80h60v80"/>
                    @break
                @case('date')
                    <path fill="none" stroke="#15715B" stroke-width="40" stroke-linecap="round" stroke-linejoin="round" d="M280 300h240v220H280zM280 370h240M340 260v70M460 260v70"/>
                    @break
                @case('receipt')
                    <path fill="none" stroke="#15715B" stroke-width="40" stroke-linecap="round" stroke-linejoin="round" d="M300 260h200v290l-50-30-50 30-50-30-50 30zM350 340h100M350 410h100"/>
                    @break
                @default
                    <path fill="#15715B" d="M312 290c0-12 10-22 22-22h132c12 0 22 10 22 22s-10 22-22 22h-44c11 16 16 35 16 53 0 24-8 49-25 68-9 10-21 19-35 25l37 37c9 9 9 23 0 31s-23 9-31 0l-64-63c-8-8-8-19-5-26 3-8 11-14 21-14 21-1 35-8 44-18 9-10 14-24 14-38s-6-27-15-37c-9-10-24-17-46-17-12 0-22-10-22-22zm0 77c0-12 10-22 22-22h132c12 0 22 10 22 22s-10 22-22 22H334c-12 0-22-10-22-22z"/>
            @endswitch
        </svg>
    </div>
    <div>
        <strong>{{ $value }}</strong>
        <span>{{ $label }}</span>
    </div>
</article>
