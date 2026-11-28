<template>
  <div class="global">
    <div class="header">
      <div class="logo">
        <img src="../assets/logo.png" alt="logo">
      </div>
      <div class="info">
        <a href="mailto:support@dserspro.com" class="Email"><img src="../assets/Email.svg" alt="">Email</a>
        <a href="https://www.messenger.com/t/DSersOfficial" target="_blank" class="Message"><img src="../assets/Message.svg" alt="">Chat</a>
      </div>
    </div>

    <div class="content" aria-live="polite" :aria-busy="getRequirementsStatusInProgress ? 'true' : 'false'">
      <div class="verifying" v-if="status === 'wait'">
        <img src="../assets/wait.png" alt="">Checking…
      </div>
      <div class="toBeBinding" v-if="status === 'connect'">
        <p>Not connected</p>
      </div>
      <div class="toBeBinding" v-if="status === 'check_required'">
        <p>Allow automatic connection checks with DSers.</p>
      </div>
      <div class="toBeBinding" v-if="status === 'unknown'">
        <p>Status unavailable</p>
      </div>
      <div class="success" v-if="status === 'succ'">
        <p><img src="../assets/success.png" alt=""><strong>Connected</strong><small>{{ userEmail }}</small></p>
      </div>
      <div class="restapi" v-if="status === 'error' && typeOferror === 'restapi'">
        <p><img src="../assets/plaint.svg" alt="">Reconnect needed</p>
      </div>

      <div class="permalinks" v-if="status === 'error' && typeOferror === 'permalinks'">
        <div class="ico">
          <img src="../assets/plaint.svg" alt="plaint"/>
        </div>
        <div class="permalinksText">
          <div class="title">Check permalinks</div>
          <div class="hint">Settings → Permalinks → Post name</div>
          <div class="img">
            <img :src="this.assetsUrl + permalinks.replace('/static/', '')" alt="permalinks">
          </div>
        </div>
      </div>
      <div class="status-actions">
        <button v-if="status === 'check_required'" type="button" class="status-link" @click="getRequirementStatus(true)">Check connection</button>
        <a v-else-if="status === 'connect'" class="status-link" :href="partner" target="_blank" rel="noopener noreferrer">Connect</a>
        <a v-else-if="status === 'unknown'" class="status-link" :href="manageUrl" target="_blank" rel="noopener noreferrer">Open DSers</a>
        <a v-else-if="status === 'succ'" class="status-link" :href="dsersUrl" target="_blank" rel="noopener noreferrer">Open DSers</a>
        <a v-else-if="status === 'error' && typeOferror === 'restapi'" class="status-link" :href="manageUrl" target="_blank" rel="noopener noreferrer">Reconnect</a>
        <button v-if="status !== 'check_required'" type="button" class="refresh-status" title="Refresh status" aria-label="Refresh status" :disabled="getRequirementsStatusInProgress" @click="getRequirementStatus()">
          <span class="dashicons dashicons-update" aria-hidden="true"></span>
        </button>
      </div>
    </div>
  </div>
</template>

<script>
/* global DsersConfig */
import axios from 'axios'
import queryString from 'query-string'
export default {
  props: {
    nonces: {
      type: Object,
      default () {
        return {}
      }
    },
    assetsUrl: {
      type: Object,
      default () {
        return {}
      }
    },
    ajaxUrl: {
      type: String,
      default: ''
    },
    l10n: {
      type: Object,
      default () {
        return {}
      }
    }
  },
  computed: {},
  watch: {
    requirementsStatus (newRequirementsStatus) {
      this.$emit('setRequirementsStatus', newRequirementsStatus)
    }
  },
  data () {
    return {
      permalinks: require('../assets/permalinks.png'),
      // tableData: [],
      getRequirementsStatusInProgress: false,
      requirementsStatus: true,
      status: 'wait', // wait connect error succ
      typeOferror: '', // permalinks restapi
      userEmail: '', // 已绑定用户Email
      dsersUrl: DsersConfig.dsersUrl,
      manageUrl: DsersConfig.manageUrl,
      partner: DsersConfig.connectUrl
    }
  },

  mounted () {
    this.getRequirementStatus()
  },
  methods: {
    getRequirementStatus (checkConnection = false) {
      if (this.getRequirementsStatusInProgress) {
        return
      }
      this.getRequirementsStatusInProgress = true
      this.status = 'wait'

      const queryArgs = {
        action: 'dsers_site_status',
        nonce: this.nonces.getRequireStatus
      }
      const request = checkConnection
        ? axios.post(this.ajaxUrl, queryString.stringify({...queryArgs, check_connection: '1'}), {
          headers: {'Content-Type': 'application/x-www-form-urlencoded'}
        })
        : axios.get(`${this.ajaxUrl}?${queryString.stringify(queryArgs)}`)
      return request.then(response => {
        if (response.status !== 200) {
          this.status = 'unknown'
          return
        }
        const status = response.data.data.status
        if (!DsersConfig.testBuild && status.partner && status.partner.link && status.partner.link.startsWith('https://ac.dsers.com/ptr/')) {
          this.partner = status.partner.link
        } else {
          this.partner = DsersConfig.connectUrl
        }
        if (!status.permalinks || !status.permalinks.pass) {
          this.status = 'error'
          this.typeOferror = 'permalinks'
          return
        }
        const connection = status.status || {}
        if (connection.state === 'connected' && connection.user_name) {
          this.status = 'succ'
          this.userEmail = connection.user_name
        } else if (connection.state === 'reauth_required') {
          this.status = 'error'
          this.typeOferror = 'restapi'
        } else if (connection.state === 'not_connected') {
          this.status = 'connect'
        } else if (connection.state === 'check_required') {
          this.status = 'check_required'
        } else {
          this.status = 'unknown'
        }
      }).catch(() => {
        this.status = 'unknown'
      }).then(() => {
        this.getRequirementsStatusInProgress = false
      })
    }
    // rowFormatter (row,column,val,index) {
    //   if (val) {
    //     return  '';
    //   }
    //   return "failed"
    // },
    // tableRowClassName ({row, rowIndex}) {
    //   if (!row.pass) {
    //     return 'warning-row'
    //   } else {
    //     return 'success-row'
    //   }
    //   return ''
    // }
  }
}
</script>

<style>
@import url('./index.css');
</style>
