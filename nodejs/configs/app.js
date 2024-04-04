const CryptoJS = require('crypto-js');

function getConfigs(encSite) {
  const key = 'XztLBTDtQLqtVkAugW1o2IClY86m5FRF'
  const vector = 'GgAAMNPWlQky24hS'

  // const decrypted = CryptoJS.AES.decrypt(encSite, CryptoJS.enc.Utf8.parse(key), {iv: CryptoJS.enc.Utf8.parse(vector)})
  // const decryptString = decrypted.toString(CryptoJS.enc.Utf8).toUpperCase()

  // return {
  //   site: decryptString.toLowerCase(),
  //   configs: {
  //     APP_MAIN_URL: process.env[`APP_MAIN_URL_${decryptString}`],
  //     APP_MAIN_API_URL: process.env[`APP_MAIN_API_URL_${decryptString}`],

  //     DB_HOST: process.env[`DB_HOST_${decryptString}`],
  //     DB_PORT: process.env[`DB_PORT_${decryptString}`],
  //     DB_NAME: process.env[`DB_NAME_${decryptString}`],
  //     DB_USERNAME: process.env[`DB_USERNAME_${decryptString}`],
  //     DB_PASSWORD: process.env[`DB_PASSWORD_${decryptString}`],
  //   },
  // }

  return {
    site: encSite.toLowerCase(),
    configs: {
      APP_MAIN_URL: process.env[`APP_MAIN_URL_${encSite}`],
      APP_MAIN_API_URL: process.env[`APP_MAIN_API_URL_${encSite}`],

      DB_HOST: process.env[`DB_HOST_${encSite}`],
      DB_PORT: process.env[`DB_PORT_${encSite}`],
      DB_NAME: process.env[`DB_NAME_${encSite}`],
      DB_USERNAME: process.env[`DB_USERNAME_${encSite}`],
      DB_PASSWORD: process.env[`DB_PASSWORD_${encSite}`],
    },
  }
}

module.exports = {
  getConfigs,
}