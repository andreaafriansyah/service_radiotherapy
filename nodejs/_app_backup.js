require('dotenv').config()

const express = require('express')
const http = require('http')
const cors = require('cors')
const {Server} = require('socket.io')
const {sequelize} = require('./database/connection')
const transformer = require('./helpers/transformer')

const app = express()
app.use(cors())
app.use(express.urlencoded({ extended: true }))
app.use(express.json())

sequelize
  .authenticate()
  .then(() => {
    console.log("Connection has been established successfully.")
  })
  .catch((err) => {
    console.error("Unable to connect to the database:", err)
  })  

const PORT = process.env.APP_PORT
const server = http.createServer(app)
const io = new Server(server, {
  cors: {
    origin: "http://192.168.0.13:7004",
    methods: ["GET", "POST"]
  }
})

app.use((req, res, next) => {
  req.io = io

  next()
})

const antrianPoliklinikRoutes = require('./services/antrian_poliklinik/route')
const pendaftaranRoutes = require('./services/pendaftaran/route')

app.get('/', (req, res) => {
  return transformer.success(res, {
    message: 'Hello World',
  })
})

app.use('/antrian-poliklinik', antrianPoliklinikRoutes)
app.use('/pendaftaran', pendaftaranRoutes)

io.on('connection', (socket) => {
  console.log('a user connected')
})

server.listen(PORT, () => {
  console.log(`Listening on Port: ${PORT}`)
})