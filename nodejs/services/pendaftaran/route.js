const express= require('express')
const router = express.Router()
const controller = require('./controller')

// const authMiddleware = require('../../middlewares/auth')

// router.use(authMiddleware)

router.post('/pasien-baru', controller.pasienBaru)
router.post('/batal-regis', controller.batalRegis)
router.post('/refresh-doctor', controller.refreshDoctor)

module.exports = router