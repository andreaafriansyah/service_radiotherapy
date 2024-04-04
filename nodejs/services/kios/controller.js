const { QueryTypes } = require('sequelize')
const transformer = require('../../helpers/transformer')

async function newQueue(req, res) {
  try {
    const payload = req.body
    const atid = payload.atid
    req.io.emit(`kios.new_queue.${atid}`)
  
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

async function incomingQueue(req, res) {
   try {
    const payload = req.body
    const aktid = payload.aktid

    req.io.emit(`kios.incoming_queue.${aktid}`, payload)
  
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
  newQueue,
  incomingQueue,
}