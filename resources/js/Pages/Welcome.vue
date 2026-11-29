<script setup>
import { computed } from 'vue'
import { Button } from '@/components/ui/button'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { formatJalaliDate } from '@/lib/dates'

const today = computed(() => formatJalaliDate(new Date()))
</script>

<template>
  <div class="min-h-screen bg-slate-100 flex items-center justify-center p-4" dir="rtl">
    <Card class="w-full max-w-md">
      <CardHeader class="text-center">
        <CardTitle class="text-2xl">همراه آفیس</CardTitle>
        <CardDescription>
          سامانه مدیریت و یکپارچه‌سازی کسب‌وکار
        </CardDescription>
      </CardHeader>
      <CardContent class="flex flex-col items-center gap-4">
        <p class="text-sm text-muted-foreground">امروز: {{ today }}</p>
        <Button>شروع کار</Button>
      </CardContent>
    </Card>
  </div>
</template>