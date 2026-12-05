import axios from 'axios'
import _ from 'lodash'
import { showNotificationMessage } from './notifications'

function emptyCustomer() {
  return {
    first_name: '',
    last_name: '',
    username: '',
    password: '',
    email: '',
    phone: '',
    gender: '',
    birthday: '',
    captcha: ''
  }
}

// Shared state and cart/account actions available to every storefront page app.
export const storefrontMixin = {
  data() {
    return {
      loading: false,
      errored: false,
      listItemCart: [],
      totalPrice: 0,
      screenDisplay: 'login',
      customer: emptyCustomer()
    }
  },
  computed: {
    now() {
      return Date.now()
    }
  },
  methods: {
    handleRequestError(error) {
      console.log(error)
      this.errored = true
    },
    getListItemCart() {
      axios.get(window.app.Urls.MINI_CART).then(response => {
        this.listItemCart = response.data.data.products
        this.totalPrice = response.data.data.total_price
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    },
    addToCart(item) {
      this.loading = true
      if (_.isEmpty(item)) {
        alert(window.app.Resources.SELECT_ITEM)
        return
      }
      axios.post(window.app.Urls.ADD_TO_CART, item).then(response => {
        this.loading = false
        showNotificationMessage(response.data)
        if (!_.isEmpty(item.redirectUrl)) {
          window.location.href = item.redirectUrl
        }
        this.getListItemCart()
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    },
    updateItemCart() {
      this.loading = true
      axios.post(window.app.Urls.UPDATE_CART, { data: this.listItemCart }).then(response => {
        const responseData = response.data
        this.loading = false
        if (!_.isEmpty(responseData.data) && !_.isEmpty(responseData.data.redirectUrl)) {
          window.location.href = responseData.data.redirectUrl
        }
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    },
    removeItemCart(item, index) {
      this.loading = true
      item.product_id = item.id
      axios.post(window.app.Urls.REMOVE_CART, item).then(response => {
        this.loading = false
        this.listItemCart.splice(index, 1)
        showNotificationMessage(response.data)
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    },
    removeAllItemCart() {
      if (!confirm(window.app.Resources.REMOVE_ALL_ITEMS)) {
        return
      }
      this.loading = true
      axios.post(window.app.Urls.REMOVE_ALL_CART, { delete_all: true }).then(response => {
        this.loading = false
        if (response.data.status === 'info') {
          this.listItemCart = []
          showNotificationMessage(response.data)
        }
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    },
    async registerCustomer() {
      const isValid = await this.$refs.registerForm.validate()
      if (!isValid) {
        return
      }
      this.loading = true
      axios.post(window.app.Urls.REGISTER_USER, this.customer).then(response => {
        const responseData = response.data
        this.loading = false
        showNotificationMessage({
          status: responseData.status ? 'success' : 'error',
          message: responseData.message
        })
        if (!_.isEmpty(responseData) && responseData.status && responseData.data && responseData.data.redirectUrl) {
          this.$refs.registerForm.reset()
          this.customer = emptyCustomer()
          window.jQuery('#myLogin').modal({ show: false })
          window.location.href = responseData.data.redirectUrl
        }
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    },
    refreshCaptcha() {
      this.loading = true
      axios.get(window.app.Urls.REFRESH_RECAPTCHA).then(response => {
        const responseData = response.data
        this.loading = false
        if (!_.isEmpty(responseData.data) && !_.isEmpty(responseData.data.captcha)) {
          window.jQuery('#refresh-captcha').html(responseData.data.captcha)
        }
      }).catch(this.handleRequestError).finally(() => {
        this.loading = false
      })
    }
  }
}
