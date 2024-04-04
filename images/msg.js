// JavaScript Document
  <!-- Hide from old browsers

  // All you have to do is put another text in the variable message.
  // Don't forget to break all lines with a ^
  // When you do not place a ^ at the end of all the message, the
  // message will not repeat

  message     = "Assalamu'alaikum Warahmatullahi Wabarakaatuhu^"+
  				"Anda sedang menggunakan teraMedik Hospital Information System.^" +
                "Jangan lupa LOGOUT apabila telah selesai menggunakan aplikasi ini. ^" +
                "Apabila ada masalah dalam penggunaanya, silahkan hubungi administrator aplikasi ini (IT Division Department).^"+
				"Jazakamullah khairan katsiran^" +
                "Wassalamu'alaikum Warahmatullahi Wabarakaatuhu, ^" +
                ".::Luthfi Mawardi ::.^" +
                "^"
  scrollSpeed = 25
  lineDelay   = 1500

  // Do not change the text below //

  txt         = ""

  function scrollText(pos) {
    if (message.charAt(pos) != '^') {
      txt    = txt + message.charAt(pos)
      status = txt
      pauze  = scrollSpeed
    }
    else {
      pauze = lineDelay
      txt   = ""
      if (pos == message.length-1) pos = -1
    }
    pos++
    setTimeout("scrollText('"+pos+"')",pauze)
  }

  // Unhide -->

