require('dotenv').config()
 
const express = require('express')
const http = require('http')
const https= require('https')
const cors = require('cors')
const fs = require('fs')
const { Server } = require('socket.io')
const { setConnection } = require('./database/connection')
const transformer = require('./helpers/transformer')
const appConfigs = require('./configs/app')
 
const app = express()
app.use(cors())
app.use(express.urlencoded({ extended: true }))
app.use(express.json())
 
// Create App Server.
const server = process.env.APP_DEVEL == 'true'
                ? http.createServer(app)
                : https.createServer({
                    key: fs.readFileSync('/etc/ssl/private.key'),
                    cert: fs.readFileSync('/etc/ssl/certificate.crt'),
                  }, app)
 
// Create Socket IO Server.
const io = new Server(server, {
  cors: {
    origins: ['http://192.168.0.13:5600'],
    methods: ["GET", "POST"]
  }
})
 
// Bind global variable.
app.use((req, res, next) => {
  // Set socket io.
  req.io = io

  // Get configs & site name.
  // const X_SITE = req.header('X-SITE')
  const X_SITE = 'MASTER'
  
  if (X_SITE) {
    const { site, configs } = appConfigs.getConfigs(X_SITE)
    req.site = site
    req.configs = configs

    // Init DB Connection.
    const sequelize = setConnection(configs)
    req.db = sequelize
    
    sequelize.authenticate()
    .then(() => {
      console.log("Connection has been established successfully.")
    })
    .catch((err) => {
      console.error("Unable to connect to the database:", err)
    })
  }

  next()
})
 
const antrianPoliklinikRoutes = require('./services/antrian_poliklinik/route')
const pendaftaranRoutes = require('./services/pendaftaran/route')
const kiosRoutes = require('./services/kios/route')
const pasienRoutes = require('./services/pasien/route')
const ranapRoutes = require('./services/ranap/route')
const backgroundProcessing = require('./services/background_processing/route')
// const migrasiRoutes = require('./services/migrasi/route')

 
app.get('/', (req, res) => {
  return res.send('Hallo Dunia')
})

app.use('/antrian-poliklinik', antrianPoliklinikRoutes)
app.use('/pendaftaran', pendaftaranRoutes)
app.use('/kios', kiosRoutes)
app.use('/pasien', pasienRoutes)
app.use('/ranap', ranapRoutes)
app.use('/background-processing', backgroundProcessing)
// app.use('/migrasi', migrasiRoutes)
 
io.on('connection', (socket) => {
  console.log('a user connected')
})
 
server.listen(process.env.APP_PORT, () => {
  console.log(`Listening on Port: ${process.env.APP_PORT}`)
})
