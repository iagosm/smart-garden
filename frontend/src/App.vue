<script setup>
import { RouterLink, RouterView } from 'vue-router'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'

const links = [
  { to: { name: 'plants' }, label: 'Plantas' },
  { to: { name: 'analysis' }, label: 'Análise' },
  { to: { name: 'history' }, label: 'Histórico' },
]
</script>

<template>
  <header class="app-header">
    <div class="app-header__inner">
      <RouterLink :to="{ name: 'plants' }" class="brand">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" />
          <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" />
        </svg>
        SmartGarden
      </RouterLink>

      <nav class="nav">
        <RouterLink v-for="link in links" :key="link.label" :to="link.to" class="nav__link">
          {{ link.label }}
        </RouterLink>
      </nav>
    </div>
  </header>

  <RouterView />

  <Toast position="top-right" />
  <ConfirmDialog />
</template>

<style scoped>
.app-header {
  background: var(--sg-surface);
  border-bottom: 1px solid var(--sg-border);
}

.app-header__inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
  min-height: 64px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 16px;
  font-weight: 600;
  color: var(--sg-text);
  text-decoration: none;
}

.brand svg {
  color: var(--sg-primary);
}

.nav {
  display: flex;
  gap: 4px;
}

.nav__link {
  padding: 10px 14px;
  border-radius: 8px;
  color: var(--sg-muted);
  text-decoration: none;
}

.nav__link:hover {
  color: var(--sg-text);
}

.nav__link.router-link-active {
  background: var(--sg-primary-soft);
  color: var(--sg-primary-strong);
  font-weight: 500;
}
</style>
