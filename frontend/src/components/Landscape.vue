<script setup lang="ts">
defineProps<{ station: string; running: boolean }>()
</script>

<template>
  <svg
    class="landscape"
    viewBox="0 0 780 180"
    fill="none"
    aria-hidden="true"
    preserveAspectRatio="xMaxYMax meet"
  >
    <defs>
      <linearGradient id="sun" x2="0" y2="1">
        <stop stop-color="#ffcc76" />
        <stop offset="1" stop-color="#ffe5a1" />
      </linearGradient>
      <linearGradient id="mist" x2="1" y2="0">
        <stop stop-color="#e8f3ee" />
        <stop offset="1" stop-color="#e8f3ee" stop-opacity="0" />
      </linearGradient>
      <g id="apple-tree">
        <path
          d="M1 -4C-19 2 -38 -6 -34 -25C-52 -35 -38 -56 -27 -56C-32 -72 -13 -84 -3 -78C9 -93 31 -76 29 -62C43 -62 51 -39 37 -31C46 -9 20 4 1 -4Z"
          fill="currentColor"
        />
        <path
          d="M-32 -26Q2 -12 29 -62C43 -62 51 -39 37 -31C46 -9 20 4 1 -4C-19 2 -38 -6 -34 -25Z"
          fill="#075d56"
          opacity=".19"
        />
        <path
          d="M1 13V-57M1 -23L22 -42M1 -33L-18 -48M-8 -41V-57M13 -34L27 -32M1 -46L14 -60"
          stroke="#21574e"
          stroke-width="3.5"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
        <g fill="#ffbd67">
          <circle cx="-23" cy="-30" r="3.2" />
          <circle cx="21" cy="-52" r="3" />
          <circle cx="16" cy="-19" r="3.4" />
          <circle cx="-6" cy="-67" r="3" />
        </g>
      </g>
      <g id="poplar">
        <path
          d="M0 -71C-8 -71 -17 -22 -12 -12C-10 -6 -5 -2 0 -2C7 -2 13 -7 13 -18C13 -35 5 -71 0 -71Z"
          fill="currentColor"
        />
        <path d="M0 -39V5" stroke="#285e54" stroke-width="2.6" />
      </g>
      <g id="vine">
        <path d="M0 -35V9M-20 -24H20" stroke="#4b6650" stroke-width="3" />
        <path
          d="M-19 -29Q-13 -41 1 -33Q15 -40 21 -29Q31 -18 12 -14Q3 -10 0 -15Q-22 -7 -19 -29Z"
          fill="#407e63"
        />
        <g fill="#384e62">
          <circle cx="-7" cy="-16" r="3" />
          <circle cx="-12" cy="-16" r="3" />
          <circle cx="-9.5" cy="-12" r="3" />
        </g>
      </g>
    </defs>
    <circle cx="512" cy="93" r="87" fill="#fff4ce" opacity=".44" />
    <circle cx="512" cy="93" r="67" fill="#ffedbb" opacity=".62" />
    <circle cx="512" cy="93" r="48" fill="url(#sun)" />
    <g stroke="#fff" opacity=".76" stroke-linecap="round" stroke-width="5">
      <path d="M244 62h57m-41-8h24m296-19h37m8 0h8m-35 9h68M134 94h34" />
    </g>
    <path d="M50 166Q182 61 309 95T590 81Q714 45 780 69V180H50Z" fill="#c6e1d7" />
    <path d="M184 175Q331 125 469 101Q537 89 630 117Q728 145 780 127V180H184Z" fill="#abd3c3" />
    <path d="M96 176Q243 80 413 129Q532 172 674 114L780 89V180H96Z" fill="#95c1aa" />
    <path d="M780 95Q601 80 423 165L384 180H780Z" fill="#74ac91" />
    <g stroke="#a6cdb0" stroke-width="2" opacity=".86">
      <path
        d="M465 167Q603 97 780 99M505 169Q615 104 780 107M535 176Q651 103 780 116M620 165Q681 121 780 124"
      />
    </g>
    <g color="#6da68d">
      <use href="#poplar" transform="translate(298 124) scale(.5)" />
      <use href="#poplar" transform="translate(309 123) scale(.38)" />
      <use href="#poplar" transform="translate(631 97) scale(.55)" />
      <use href="#poplar" transform="translate(644 94) scale(.78)" />
      <use href="#poplar" transform="translate(658 95) scale(.51)" />
    </g>
    <path d="M11 180Q183 122 346 137Q506 163 604 180Z" fill="#78b493" />
    <path d="M147 180Q284 119 419 147L550 180Z" fill="#61a185" />
    <path d="M204 180Q370 127 575 170L666 180Z" fill="#4e9075" />
    <path d="M414 180Q616 120 780 132V180Z" fill="#498769" />
    <use href="#apple-tree" transform="translate(208 152) scale(.46)" color="#55987e" />
    <use href="#apple-tree" transform="translate(257 148) scale(.7)" color="#418e75" />
    <use href="#apple-tree" transform="translate(305 157) scale(.4)" color="#32806a" />
    <use href="#poplar" transform="translate(540 151) scale(.54)" color="#45866e" />
    <g v-if="station === 'MSK-03'" stroke="#377b6d" stroke-linejoin="round" stroke-width="3">
      <path d="M583 148V98L624 64H713L758 98V148Z" fill="#d3f0e4" />
      <path
        d="M583 98H758M624 64L669 98V148M654 64L699 98V148M684 64L729 98V148M583 123H758M606 148V110H645V148"
      />
      <path d="M591 94L623 69L654 94Z" stroke="none" fill="white" opacity=".55" />
    </g>
    <g v-else-if="station === 'MSK-02'">
      <use
        v-for="n in 6"
        :key="n"
        href="#vine"
        :transform="'translate(' + (527 + 42 * n) + ' ' + (160 - n * 5) + ') scale(1.14)'"
      />
      <use
        v-for="n in 4"
        :key="'vine' + n"
        href="#vine"
        :transform="'translate(' + (554 + 59 * n) + ' ' + (183 - n * 5) + ') scale(1.48)'"
      />
    </g>
    <g v-else>
      <use href="#apple-tree" transform="translate(593 142) scale(.72)" color="#559b76" />
      <use href="#apple-tree" transform="translate(731 134) scale(.89)" color="#579872" />
      <use href="#apple-tree" transform="translate(662 146) scale(1.35)" color="#338469" />
      <use href="#apple-tree" transform="translate(774 155) scale(.64)" color="#32765f" />
    </g>
    <path d="M460 180Q615 139 780 157V180Z" fill="#34785f" />
    <g stroke="#194e47" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
      <path d="M402 153V39M378 155L402 100L426 155M388 136H416M358 74H445M365 74V91M438 65V74" />
      <path d="M389 97H415L411 84H393Z" fill="#f7faf1" />
      <path d="M356 79H378V100H356Z" fill="#f9f9eb" />
      <path d="M356 86H378M356 93H378" stroke-width="1.8" />
      <path d="M423 59H451L446 71H428Z" fill="#f6f9f0" />
      <g class="cups" :class="{ spinning: running }">
        <path d="M402 39L381 27M402 39L424 27M402 39L402 62" />
        <g fill="#21554f" stroke-width="1.5">
          <path d="M372 27a9 9 0 0 1 18 0Z" transform="rotate(30 381 27)" />
          <path d="M415 27a9 9 0 0 1 18 0Z" transform="rotate(150 424 27)" />
          <path d="M393 62a9 9 0 0 1 18 0Z" transform="rotate(270 402 62)" />
          <circle cx="402" cy="39" r="4" />
        </g>
      </g>
    </g>
    <path
      d="M270 65q4-2 10 3 3-6 9-7m-58 23q4-2 8 2 3-5 6-5M556 63q4-2 9 3 3-6 9-6"
      stroke="#42786f"
      stroke-width="1.65"
      stroke-linecap="round"
    />
    <path d="M0 0H350V180H0Z" fill="url(#mist)" />
    <g stroke="#286b55" stroke-width="2.2" stroke-linecap="round">
      <path d="M579 169l-1-5m2 5l3-7m143 9l-2-5m4 5l3-9m2 9l4-5M335 162l-2-5m4 5l2-7m106 10l-1-6m3 6l4-7" />
    </g>
  </svg>
</template>

<style scoped>
.landscape {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 74%;
  height: 100%;
  pointer-events: none;
}
.cups {
  transform-origin: 402px 39px;
}
.spinning {
  animation: measure 14s linear infinite;
}
@keyframes measure {
  to {
    transform: rotate(360deg);
  }
}
@media (prefers-reduced-motion: reduce) {
  .spinning {
    animation: none;
  }
}
@media (max-width: 750px) {
  .landscape {
    width: 75%;
    height: auto;
    right: -5%;
  }
}
@media (max-width: 530px) {
  .landscape {
    width: 120%;
    max-width: 510px;
    right: -15px;
  }
}
</style>
