const express= require('express')
const router = express.Router()
const controller = require('./controller')

const authMiddleware = require('../../middlewares/auth')

router.use(authMiddleware)

router.get('/x', controller.uploadProcess)
router.post('/upload-process', controller.uploadProcess)

module.exports = router