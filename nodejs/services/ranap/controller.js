const { QueryTypes } = require('sequelize')
const transformer = require('../../helpers/transformer')

async function updateDashboard(req, res) {
   try {
    const payload = req.body

    req.io.emit(`ranap.update-dashboard`, payload)
  
    return transformer.success(res, {
      message: 'Success.',
    })
  } catch (err) {
    console.log(err.message);
    return transformer.failed(res, {
      message: "Failed.",
    })
  }
}

module.exports = {
  updateDashboard,
}
