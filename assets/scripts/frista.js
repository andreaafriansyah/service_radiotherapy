/**
 * 
 *  Library untuk Frista BPJS Kesehatan
 * 
 */

 class FristaBPJS
 {
     HOST;
     LOGS_URL;

     constructor ({
         host='https://frista.bpjs-kesehatan.go.id/frista-api-dev',
         jquery=null
     }={})
     {
         this.HOST = host;
         this.LOGS_URL = "?mod=verifikasi_bpjs&cmd=store_logs_frista_bpjs";
        
         if (jquery) {
            $ = jquery;
         }
     }

     /**
      * Fungsi untuk init frista
      * 
      * @param {string} username
      * @param {string} password
      * 
      * @returns this
      */
     async init({ username, password })
     {
         const url = `${this.HOST}/user/login`;
         let payload = {
             username: username,
             password: password
         };
         
         try {
             let result = await this.#postRequest({
                 url: url,
                 payload: payload,
                 type: 'json'
             });
 
             if (!result.token) {
                 return false;
             }
 
             this.TOKEN = result.token;
 
             return this;
         } catch (error) {
             return this;
         }
     }
 
 
     /**
      * Fungsi Upload Master Wajah ke FRISTA
      * 
      * @param {Object} fileElement
      * @param {Object} nikElement
      * 
      * @return {Object}
      */
     async uploadMasterWajah({$file, $nik})
     {
         let response = {
             success: false,
             message: 'Gagal upload master wajah',
         }

         $file = this.#elementFilter($file);
         $nik = this.#elementFilter($nik);
 
         let validasi = this.#validasiInput({
             $file: $file, 
             $nik: $nik
         });
 
         if (!validasi.success) {
             return {
                 ...response,
                 message: validasi.message
             };
         }
         
         const url = `${this.HOST}/face/upload`;
 
         let payload = new FormData();
 
         $.each($file.files, (_, file) => {
             payload.append('file', file, file.name);
         });
 
         payload.append('id', $nik.value);
 
         try {
             let result = await this.#postRequest({
                 url: url, 
                 payload: payload, 
                 type: 'form-data'
             });

             this.#createLogs({
                type: 'master',
                url: url,
                method: 'POST',
                result: result,
                nik: $nik.value
             });
 
             if (!result.status) {
                 return {
                     ...response,
                     responseData: result
                 };
             }
             
             return {
                 success: true,
                 message: 'Berhasil upload master wajah',
                 responseData: result
             };
         } catch (error) {
             return {
                 ...response,
                 error: error
             };
         }
     }
 
     /**
      * Fungsi upload foto untuk proses Match ke FRISTA
      * 
      * @param {string} file 
      * @param {string} nik 
      * 
      * @return {Object}
      */
     async uploadMatchWajah({file, nik})
     {
         let response = {
             success: false,
             message: 'Gagal verifikasi wajah',
         }
 
         let validasi = this.#validasiInput({
             $nik: nik
         });
 
         if (!validasi.success) {
             return {
                 ...response,
                 message: validasi.message
             };
         }
 
         const url = `${this.HOST}/face/match`;
 
         let fileName = (Math.random() + 1).toString(36).substring(7);
         file = this.#dataURLtoFile(file, `${fileName}.jpg`);
 
         let payload = new FormData();
         payload.append('file', file, file.name);
         payload.append('id', nik);
 
         try {
             let result = await this.#postRequest({
                 url: url, 
                 payload: payload, 
                 type: 'form-data',
             });

             this.#createLogs({
                type: 'match',
                url: url,
                method: 'POST',
                result: result,
                nik: nik
             });
 
             if (!result.status) {
                 return {
                     ...response,
                     responseData: result
                 };
             }
             
             return {
                 success: true,
                 message: 'Wajah berhasil diverifikasi',
                 responseData: result
             };
         } catch (error) {
             return {
                 ...response,
                 error: error
             };
         }
     }
 
     /**
      * --------------------------------------------------------
      * 
      *      Helper Function Section 
      * 
      * --------------------------------------------------------
      */

     #createLogs(data)
     {
        this.#postRequest({
            url: this.LOGS_URL,
            payload: data,
            type: 'json',
            logs: true
        });
     }

     #elementFilter($element)
     {
        if ($element[0]) {
            return $element[0];
        }

        return $element;
     }
 
     #dataURLtoFile(dataurl, filename) {
         var arr = dataurl.split(','),
             mime = arr[0].match(/:(.*?);/)[1],
             bstr = atob(arr[1]), 
             n = bstr.length, 
             u8arr = new Uint8Array(n);
             
         while(n--){
             u8arr[n] = bstr.charCodeAt(n);
         }
         
         return new File([u8arr], filename, {type:mime});
     }
 
     #validasiInput({$file, $nik})
     {
         let nik = $nik;
 
         if (typeof $nik === 'object') {
             nik = $nik.value;
         }

         if (!$file) {
            $file = {
                files: {
                    length: 1
                }
            };
         }
 
         let validasiImage = $file.files.length > 0;
         let validasiNik = this.#nikFormat(nik);
         let emptyNik = nik.length === 0;
         let res = {
             success: false
         };
 
         if (!validasiImage && (emptyNik || !validasiNik)) {
             return {
                 ...res,
                 message: "Silahkan Masukan NIK 16 Digit dan Berkas Foto !"
             };
         }
 
         if (emptyNik) {
             return {
                 ...res,
                 message: "Silahkan Masukan NIK 16 !"
             }
         }
 
         if (!validasiNik) {
             return {
                 ...res,
                 message: "NIK kurang dari 16 Digit !"
             }
         }
 
         if (!validasiImage) {
             return {
                 ...res,
                 message: "Silahkan Masukan Berkas Foto !"
             }
         }
 
         return {
             success: true,
             message: "Data Lengkap"
         }
     }
 
     #nikFormat(nik)
     {
         const nikPattern = /[0-9]{16}/;
 
         let nikFormat = nikPattern.test(nik);
 
         if (!nikFormat) {
             return false;
         }
 
         return true;
     }
 
     async #postRequest({url, payload, type, logs=false})
     {
         let method = 'POST';
         let process = false;
         let contentType = false;
         let headers = {};
 
         if (this.TOKEN && !logs) {
             headers = {
                 ...headers,
                 'Authorization': `Bearer ${this.TOKEN}`,
             }
         }
         
         if (type === 'json') {
             process = true;
             contentType = true;
             headers = {
                 ...headers,
                 'Content-Type': 'application/json'
             }
         }

         if (type === 'json' && !logs) {
            payload = JSON.stringify(payload);
         }

         if (logs) {
            method = 'GET';
         }

         return $.ajax({
             type: method,
             url: url,
             headers: headers,
             async: false,
             data: payload,
             processData: process,
             contentType: contentType
         });
     }
 }
 