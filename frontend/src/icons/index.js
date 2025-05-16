import { h } from 'vue'

export const RefreshIcon = () => h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
  h('path', { d: 'M23 4v6h-6' }),
  h('path', { d: 'M1 20v-6h6' }),
  h('path', { d: 'M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15' })
])

// Iconos importados de Naive UI
export const LogoIcon = () => h('svg', {
    width: '24',
    height: '24',
    viewBox: '0 0 24 24',
    fill: 'none',
    stroke: '#2080f0'
  }, [
    h('path', {
      d: 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z',
      'stroke-width': '2',
      'stroke-linecap': 'round',
      'stroke-linejoin': 'round'
    }),
    h('circle', {
      cx: '12',
      cy: '9',
      r: '2.5',
      'stroke-width': '2',
      'stroke-linecap': 'round',
      'stroke-linejoin': 'round'
    }),
    h('path', {
      d: 'M12 2v4M12 20v2M2 12h4M20 12h4',
      'stroke-width': '2',
      'stroke-linecap': 'round',
      'stroke-linejoin': 'round'
    })
  ]);
  
export const DashboardIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('rect', { x: '3', y: '3', width: '7', height: '7' }),
      h('rect', { x: '14', y: '3', width: '7', height: '7' }),
      h('rect', { x: '14', y: '14', width: '7', height: '7' }),
      h('rect', { x: '3', y: '14', width: '7', height: '7' })
    ]);
  }
  
export const DevicesIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('rect', { x: '5', y: '2', width: '14', height: '20', rx: '2', ry: '2' }),
      h('line', { x1: '12', y1: '18', x2: '12', y2: '18.01' })
    ]);
  }
  
export const MenuIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('line', { x1: '3', y1: '12', x2: '21', y2: '12' }),
      h('line', { x1: '3', y1: '6', x2: '21', y2: '6' }),
      h('line', { x1: '3', y1: '18', x2: '21', y2: '18' })
    ]);
  }
  
export const UserIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('path', { d: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2' }),
      h('circle', { cx: '12', cy: '7', r: '4' })
    ]);
  }
  
export const AssetsIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('path', { d: 'M21 8V21H3V8' }),
      h('path', { d: 'M3 4h18v4H3z' }),
      h('path', { d: 'M10 12h4' }),
      h('path', { d: 'M12 8v13' })
    ]);
  }
  
export const CategoriesIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('path', { d: 'M9 5H2v7l6.29 6.29c.39.39 1.02.39 1.41 0l3.3-3.29c.39-.39.39-1.02 0-1.41L7 8' }),
      h('path', { d: 'M6 9.01l.01-.011' })
    ]);
  }
  
export const CompaniesIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('path', { d: 'M3 21h18' }),
      h('rect', { x: '5', y: '8', width: '14', height: '13' }),
      h('path', { d: 'M8 21v-4' }),
      h('path', { d: 'M8 13h.01' }),
      h('path', { d: 'M12 13h.01' }),
      h('path', { d: 'M16 13h.01' }),
      h('path', { d: 'M8 17h.01' }),
      h('path', { d: 'M12 17h.01' }),
      h('path', { d: 'M16 17h.01' })
    ]);
  }
  
export const GeocercasIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('circle', { cx: '12', cy: '10', r: '3' }),
      h('path', { d: 'M12 21.7C17.3 17 20 13 20 10a8 8 0 1 0-16 0c0 3 2.7 6.9 8 11.7z' }),
      h('circle', { cx: '12', cy: '10', r: '7', 'stroke-dasharray': '2' })
    ]);
  }
  
export const SimsIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('path', { d: 'M6 3h12l4 4v10a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V7l4-4z' }),
      h('path', { d: 'M10 14h4' }),
      h('path', { d: 'M10 11h4' }),
      h('path', { d: 'M10 8h4' })
    ]);
  }
  
export const UsersIcon = () => {
    return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
      h('path', { d: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2' }),
      h('circle', { cx: '9', cy: '7', r: '4' }),
      h('path', { d: 'M23 21v-2a4 4 0 0 0-3-3.87' }),
      h('path', { d: 'M16 3.13a4 4 0 0 1 0 7.75' })
    ]);
  }
