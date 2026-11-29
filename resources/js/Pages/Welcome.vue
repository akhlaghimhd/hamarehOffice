<script setup>
import { Button } from '@/components/ui/button'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
</script>

<template>
  <div class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <Card class="w-full max-w-md">
      <CardHeader class="text-center">
        <CardTitle class="text-2xl">hamarehOffice</CardTitle>
        <CardDescription>
          سیستم مدیریت شرکت — Laravel + Inertia + Vue 3 + shadcn-vue
        </CardDescription>
      </CardHeader>
      <CardContent class="flex justify-center">
        <Button>شروع کار</Button>
      </CardContent>
    </Card>
  </div>
</template>
