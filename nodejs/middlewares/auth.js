const { default: axios } = require("axios")
const transformer = require('../helpers/transformer')

module.exports = async (req, res, next) => {
  const AuthHeader = req.get('Authorization')
  const baseURL = req.configs.APP_MAIN_API_URL

  try {
    const res = await axios.get(baseURL + '/auth/user', {
      headers: {
        Authorization: AuthHeader
      }
    })

    const user = res.data
    
    req.user = user

    next()
  } catch (err) {
    return transformer.failed(res, {
      message: "Failed to authenthicate user.",
      code: 500,
    })
  }
}