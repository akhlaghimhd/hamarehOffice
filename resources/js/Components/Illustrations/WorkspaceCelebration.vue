<template>
  <div class="workspace-illustration" aria-hidden="true">
    <svg viewBox="0 0 220 132" fill="none" xmlns="http://www.w3.org/2000/svg">
      <ellipse cx="111" cy="119" rx="83" ry="7" fill="#EDE7F7"/>
      <circle class="wi-confetti wi-confetti-a" cx="44" cy="27" r="4" fill="#F5B544"/>
      <path class="wi-confetti wi-confetti-b" d="m166 19 8 3-5 7-3-10Z" fill="#A020F0"/>
      <path class="wi-confetti wi-confetti-c" d="m188 48 7-4 3 8-10-4Z" fill="#55B9AE"/>
      <circle cx="112" cy="28" r="24" fill="#EDE2FF"/>
      <circle cx="112" cy="28" r="17" fill="#1769C2"/>
      <path d="m103 28 6 6 12-13" stroke="white" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
      <g class="wi-person-left">
        <path d="M47 61 34 47 27 33" stroke="#F0B98E" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="m69 60 12-17 1-15" stroke="#F0B98E" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M45 59c7-5 19-5 26 1l5 27-9 12H43l-7-21 9-18Z" fill="#C8D6D9"/>
        <path d="m43 94 27-1-2 17-17 1-8-17Z" fill="#1769C2"/>
        <path d="m52 109-7 9M67 109l-1 9" stroke="#26364B" stroke-width="4" stroke-linecap="round"/>
        <circle cx="56" cy="48" r="11" fill="#F0B98E"/>
        <path d="M46 47c-2-9 5-15 13-13 7 2 10 7 8 13-3-3-5-6-8-8-4 4-8 5-13 5Z" fill="#25364B"/>
      </g>
      <g class="wi-person-right">
        <path d="m144 77-13 15-12 1" stroke="#F0B98E" stroke-width="8" stroke-linecap="round"/>
        <path d="m164 76 12 13 13-2" stroke="#F0B98E" stroke-width="8" stroke-linecap="round"/>
        <path d="M143 72c8-8 20-8 27 0l-2 22-25 2-7-12 7-12Z" fill="#F5F7FB"/>
        <path d="m145 94 23 0 2 16-14 8-13-8 2-16Z" fill="#D9DDE8"/>
        <path d="m154 118-10 1M166 118l9 1" stroke="#26364B" stroke-width="4" stroke-linecap="round"/>
        <circle cx="155" cy="61" r="10" fill="#F0B98E"/>
        <path d="M145 60c-1-7 4-13 12-13 8 1 11 7 9 13-5-1-10-4-13-8-2 4-5 5-8 5Z" fill="#25364B"/>
      </g>
      <g class="wi-mini-card">
        <rect x="17" y="82" width="31" height="22" rx="7" fill="white" stroke="#E8DDF8"/>
        <path d="m25 93 4 4 8-9" stroke="#55B9AE" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
      </g>
      <circle class="wi-spark" cx="192" cy="83" r="5" fill="#F5B544"/>
      <path d="m191 70 2-5 2 5 5 2-5 2-2 5-2-5-5-2 5-2Z" fill="#A020F0" opacity=".7"/>
    </svg>
  </div>
</template>

<style scoped>
.workspace-illustration { width: clamp(112px, 17vw, 184px); height: auto; flex: 0 0 auto; }
.workspace-illustration svg { display: block; width: 100%; height: auto; overflow: visible; }
.wi-confetti-a { animation: wi-drift 4.4s ease-in-out infinite; transform-origin: center; }
.wi-confetti-b { animation: wi-drift 3.8s ease-in-out .4s infinite; transform-origin: center; }
.wi-confetti-c { animation: wi-drift 5s ease-in-out .8s infinite; transform-origin: center; }
.wi-person-left { animation: wi-bob 3.8s ease-in-out infinite; transform-origin: 57px 116px; }
.wi-person-right { animation: wi-bob 4.1s ease-in-out .3s infinite; transform-origin: 155px 116px; }
.wi-mini-card { animation: wi-float 4s ease-in-out infinite; }
.wi-spark { animation: wi-spark 2.8s ease-in-out infinite; transform-origin: center; }
@keyframes wi-drift { 0%,100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-5px) rotate(8deg); } }
@keyframes wi-bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-2px); } }
@keyframes wi-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
@keyframes wi-spark { 0%,100% { opacity: .55; transform: scale(.9) rotate(0); } 50% { opacity: 1; transform: scale(1.12) rotate(12deg); } }
@media (prefers-reduced-motion: reduce) { *,*::before,*::after { animation: none !important; } }
</style>
