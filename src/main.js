// The Vue build version to load with the `import` command
// (runtime-only or standalone) has been set in webpack.base.conf with an alias.
import Vue from 'vue'
import ElementUI from 'element-ui'
import 'element-ui/lib/theme-chalk/index.css'
import App from './App'

Vue.use(ElementUI)

function ready (fn) {
  if (document.readyState !== 'loading') {
    fn()
  } else {
    document.addEventListener('DOMContentLoaded', fn)
  }
}

ready(() => {
  const appEl = document.querySelector('.dsers_admin_index_interface')

  if (!appEl) {
    return
  }

  const vRouter = new Vue({
    el: appEl,
    render: h => h(App)
  })

  Vue.use(vRouter)
})
