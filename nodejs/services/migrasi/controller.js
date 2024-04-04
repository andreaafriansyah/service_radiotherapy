const { QueryTypes } = require('sequelize')
const transformer = require('../../helpers/transformer')

async function uploadProcess(req, res) {
  try {
    const payload = req.body
    const output = payload.percent
    const tipe = payload.tipe
    req.io.emit(`migrasi.upload-process.${tipe}.${req.site}`,output)
  
    return transformer.success(res, {
      message: 'Success to refresh doctor.',
    })
  } catch (err) {
    return transformer.failed(res, {
      message: "Failed to refresh doctor.",
    })
  }
}

module.exports = {
  uploadProcess,
}