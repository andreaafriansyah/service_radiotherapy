const { QueryTypes } = require('sequelize')
const transformer = require('../../helpers/transformer')

async function refreshPlafon(req, res) {
  try {
    const payload = req.body
    const regpid = payload.regpid
    req.io.emit(`pasien.refresh_plafon.${regpid}`)
  
    return transformer.success(res, {
      message: 'Success.'
    })
  } catch (err) {
    console.log(err.message);
    return transformer.failed(res, {
      message: "Failed.",
    })
  }
}

module.exports = {
  refreshPlafon,
}