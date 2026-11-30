<template>
  <div class="team-illustration" aria-hidden="true">
    <svg viewBox="0 0 184 112" fill="none" xmlns="http://www.w3.org/2000/svg">
      <ellipse cx="92" cy="103" rx="77" ry="6" fill="#EEE8F8"/>
      <path d="M38 43 61 30 88 41 116 25 145 43" stroke="#D8C4F1" stroke-width="2" stroke-dasharray="4 5" stroke-linecap="round"/>
      <g class="ti-avatar ti-avatar-one">
        <circle cx="38" cy="43" r="17" fill="#F2E8FF"/>
        <circle cx="38" cy="39" r="7" fill="#F0B98E"/>
        <path d="M31 38c0-7 4-10 9-9 5 1 7 5 5 10-3-2-6-4-8-6-1 3-3 4-6 5Z" fill="#27364B"/>
        <path d="M28 52c5-5 15-5 20 0l-2 12H30l-2-12Z" fill="#1769C2"/>
      </g>
      <g class="ti-avatar ti-avatar-two">
        <circle cx="88" cy="41" r="20" fill="#E4F4F2"/>
        <circle cx="88" cy="36" r="8" fill="#F0B98E"/>
        <path d="M80 35c-1-7 4-12 10-11 6 1 9 6 7 12-4-2-7-4-10-7-2 3-4 5-7 6Z" fill="#27364B"/>
        <path d="M76 51c6-6 18-6 24 0l-2 15H78l-2-15Z" fill="#55B9AE"/>
      </g>
      <g class="ti-avatar ti-avatar-three">
        <circle cx="145" cy="43" r="17" fill="#FDF0D9"/>
        <circle cx="145" cy="39" r="7" fill="#F0B98E"/>
        <path d="M138 38c0-7 4-10 9-9 5 1 7 5 5 10-3-2-6-4-8-6-1 3-3 4-6 5Z" fill="#27364B"/>
        <path d="M135 52c5-5 15-5 20 0l-2 12h-16l-2-12Z" fill="#A020F0"/>
      </g>
      <rect x="66" y="75" width="52" height="20" rx="8" fill="white" stroke="#E9D5FF"/>
      <path d="m78 85 5 5 10-11" stroke="#55B9AE" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      <circle class="ti-spark" cx="159" cy="78" r="4" fill="#F5B544"/>
      <path d="m21 73 2-5 2 5 5 2-5 2-2 5-2-5-5-2 5-2Z" fill="#A020F0" opacity=".7"/>
    </svg>
  </div>
</template>
<style scoped>
.team-illustration { width: clamp(76px, 14vw, 132px); height: auto; flex: 0 0 auto; }
.team-illustration svg { display:block; width:100%; height:auto; overflow:visible; }
.ti-avatar { transform-box: fill-box; transform-origin: center bottom; animation: ti-pop 4s ease-in-out infinite; }
.ti-avatar-two { animation-delay: .35s; }
.ti-avatar-three { animation-delay: .7s; }
.ti-spark { animation: ti-twinkle 2.7s ease-in-out infinite; transform-origin:center; }
@keyframes ti-pop { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-2px); } }
@keyframes ti-twinkle { 0%,100% { opacity:.45; transform:scale(.85); } 50% { opacity:1; transform:scale(1.2); } }
@media (prefers-reduced-motion: reduce) { *,*::before,*::after { animation:none !important; } }
</style>
