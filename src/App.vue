<template>
  <div id="app">
    <Verify
    :ajax-url="ajaxUrl"
    :l10n="l10n"
    :nonces="nonces"
    :assetsUrl="assetsUrl"
    @setRequirementsStatus="setRequirementsStatus"
    />
  </div>
</template>

<script>
/* global DsersConfig */
import Verify from './components/verify'
export default {
  components: {
    Verify
  },
  data () {
    return {
      ajaxUrl: DsersConfig.ajaxUrl,
      assetsSrcUrl: DsersConfig.assetsSrcUrl,
      assetsUrl: DsersConfig.assetsUrl,
      l10n: DsersConfig.l10n,
      nonces: DsersConfig.nonces,
      requirementsStatus: null,
      storeUrl: DsersConfig.storeUrl,
      adminUrl: DsersConfig.adminUrl,
      authToken: DsersConfig.authToken,
      userId: DsersConfig.userId,
      shopUrl: DsersConfig.shopUrl
    }
  },
  computed: {
    allRequirementsPassed () {
      if (!this.requirementsStatus) {
        return false
      }

      return Object.values(this.requirementsStatus).find(
        requirement => !requirement.pass
      ) === undefined
    }
  },
  methods: {
    setErrorMessage ({ message }) {
      alert(message)
    },
    setRequirementsStatus (requirementsStatus) {
      this.requirementsStatus = requirementsStatus
    }
  }
}
</script>

<style>
#app {
  font-family: 'Avenir', Helvetica, Arial, sans-serif;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  text-align: center;
  color: #2c3e50;
  margin-top: 60px;
  font-size: 14px;
  width: 97%;
}
#adminmenu .wp-menu-image img {
  width: 19px;
  height: 19px;
}
a {
  text-decoration: none;
}
</style>
