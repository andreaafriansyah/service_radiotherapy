const express = require('express')
const router = express.Router()
const controller = require('./controller')

const authMiddleware = require('../../middlewares/auth')

router.post('/new-queue', controller.newQueue)
router.post('/incoming-queue', controller.incomingQueue)

module.exports = router