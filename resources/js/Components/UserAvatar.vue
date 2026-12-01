<script setup lang="ts">
import { computed } from 'vue'
const props = withDefaults(defineProps<{ avatarPath?: string | null; name?: string; size?: 'sm' | 'md' | 'lg' }>(), { avatarPath: null, name: '', size: 'md' })
const presets: Record<string, { emoji: string; gradient: string }> = {
  orbit: { emoji: '🪐', gradient: 'linear-gradient(135deg,#d8b4fe,#7c3aed)' },
  fox: { emoji: '🦊', gradient: 'linear-gradient(135deg,#fed7aa,#f97316)' },
  spark: { emoji: '✨', gradient: 'linear-gradient(135deg,#fde68a,#f59e0b)' },
  bot: { emoji: '🤖', gradient: 'linear-gradient(135deg,#bfdbfe,#2563eb)' },
  cat: { emoji: '🐱', gradient: 'linear-gradient(135deg,#fbcfe8,#db2777)' },
  plant: { emoji: '🌱', gradient: 'linear-gradient(135deg,#bbf7d0,#16a34a)' },
  rocket: { emoji: '🚀', gradient: 'linear-gradient(135deg,#c4b5fd,#4f46e5)' },
  wave: { emoji: '🌊', gradient: 'linear-gradient(135deg,#a5f3fc,#0891b2)' },
  moon: { emoji: '🌙', gradient: 'linear-gradient(135deg,#cbd5e1,#475569)' },
  rainbow: { emoji: '🌈', gradient: 'linear-gradient(135deg,#fbcfe8,#a78bfa,#67e8f9)' },
  heart: { emoji: '💖', gradient: 'linear-gradient(135deg,#fda4af,#e11d48)' },
  mushroom: { emoji: '🍄', gradient: 'linear-gradient(135deg,#fecaca,#dc2626)' },
}
const presetKey = computed(() => props.avatarPath?.startsWith('preset:') ? props.avatarPath.slice(7) : '')
const preset = computed(() => presets[presetKey.value])
const imageUrl = computed(() => props.avatarPath && !props.avatarPath.startsWith('preset:') ? ((props.avatarPath.startsWith('/') || props.avatarPath.startsWith('http') || props.avatarPath.startsWith('blob:') || props.avatarPath.startsWith('data:')) ? props.avatarPath : '/storage/' + props.avatarPath) : '')
const dimension = computed(() => props.size === 'lg' ? 'size-20 text-3xl' : props.size === 'sm' ? 'size-8 text-sm' : 'size-10 text-lg')
const initial = computed(() => props.name.trim().charAt(0) || 'هـ')
</script>

<template>
  <div class="flex shrink-0 items-center justify-center overflow-hidden rounded-2xl ring-1 ring-black/5" :class="dimension" :style="{ background: preset?.gradient || 'linear-gradient(135deg,#ede9fe,#ddd6fe)' }">
    <img v-if="imageUrl" :src="imageUrl" :alt="name" class="size-full object-cover" />
    <span v-else-if="preset" aria-hidden="true">{{ preset.emoji }}</span>
    <span v-else class="font-bold text-violet-700">{{ initial }}</span>
  </div>
</template>
