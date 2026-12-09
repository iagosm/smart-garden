import { definePreset } from '@primeuix/themes'
import Aura from '@primeuix/themes/aura'

export default definePreset(Aura, {
  semantic: {
    primary: {
      50: '#eef3ec',
      100: '#d9e6d6',
      200: '#b5cdb0',
      300: '#8bb084',
      400: '#5f8f5c',
      500: '#2f6b3f',
      600: '#285c36',
      700: '#1f4a2b',
      800: '#183a22',
      900: '#122b19',
      950: '#0b1c10',
    },
    colorScheme: {
      light: {
        surface: {
          0: '#ffffff',
          50: '{stone.50}',
          100: '{stone.100}',
          200: '{stone.200}',
          300: '{stone.300}',
          400: '{stone.400}',
          500: '{stone.500}',
          600: '{stone.600}',
          700: '{stone.700}',
          800: '{stone.800}',
          900: '{stone.900}',
          950: '{stone.950}',
        },
      },
    },
  },
})
