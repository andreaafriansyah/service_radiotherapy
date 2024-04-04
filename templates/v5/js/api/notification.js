const $notyList = $(`<li>
    <span class="noty-alert fa fa-circle"></span>
    <div class="noty-item">
        <div style="float: left;" class="description">{description}</div>
        <div style="float: right;">
            <span class="fa fa-circle-notch fa-circle-o-notch fa-spin on-progress"></span>
            <a class="fa fa-download finish" style="cursor: pointer"></a>
        </div>    
    </div>
</li>`);

function initNotification(urlNodejs) {

  const socket = io(urlNodejs);

  socket.on('connect_error', () => {
    console.error('gagal terhubung dengan websocket');
  });

  socket.on('connect', () => {
    getBackgroundProcess()
  });

  socket.on('background_processing.clear_history', () => {
    $('.noty-list').html('');
    $('.noty-info').html(`<i class="fa fa-info-circle"></i> &nbsp; Tidak ada laporan.`)
    $('.noty-btn > .noty-alert').css({ 'visibility': 'hidden' });
  })

  socket.on('background_processing.download_file', (bgpid) => {
    const $li = $(`#process_${bgpid}`);
    $li.find('.noty-alert').css({ 'visibility': 'hidden' });
    $li.find('.fa-download').css({ 'color': '#ddd' });

    let visibleNotification = $('.noty-list').children().find('.noty-alert').filter((_, element) => $(element).css('visibility') === 'visible').length;

    if (visibleNotification < 1) {
      $('.noty-btn').find('.noty-alert').css({ 'visibility': 'hidden' })
    }
  });

  socket.on('background_processing.report.process', (process) => {

    let $process = $(`#process_${process.bgpid}`);

    if ($process.length < 1) {
      $('.noty-btn').effect( "shake", { direction: "left", times: 4, distance: 1 }, 50 );
      pushNewProcess(process);
      $process = $(`#process_${process.bgpid}`);
    }

    $process.find('.description').html(`${process.description}`);

    if (parseInt(process.progress) === 100) {
      $process.find('.on-progress').hide();
      $process.find('.finish').show();
      $process.find('.noty-alert').css({ 'visibility': 'visible' });
      
      $('.noty-btn > .noty-alert').css({ 'visibility': 'visible' });
    }
    
    if ($('.noty-info').attr('data-empty') === 'false') {
      $('.noty-info').html('<i class="fa fa-info-circle"></i> &nbsp; hanya menampilkan 5 proses terakhir')
    }

  });

  $('.noty-btn').click(() => {
    $('.notifications').toggleClass('show');
  });

  $('iframe').on('load', function () {
    let iframeDocument = this.contentDocument || this.contentWindow.document;

    $(iframeDocument).on('click', function () {
      if ($('.notifications').hasClass('show')) {
        $('.notifications').toggleClass('show');
      }
    });
  });

  $(document).on('click', '.fa-download', async (e) => {
    const $this = $(e.target);
    const bgpid = $this.closest('li').attr('data-bgpid');
    const url = `http://192.168.3.9:5000/api/laporan/penjualan-obat/download/${bgpid}`;

    try {
      await new Promise((resolve) => setTimeout(resolve, 100)); // Delay execution by 100 milliseconds
      await downloadFile(url);

      $this.closest('li').find('.noty-alert').css({ 'visibility': 'hidden' });
      $this.css({ 'color': '#ddd' });

      let visibleNotification = $('.noty-list').children().find('.noty-alert').filter((_, element) => $(element).css('visibility') === 'visible').length;

      if (visibleNotification < 1) {
        $('.noty-btn').find('.noty-alert').css({ 'visibility': 'hidden' })
      }
    } catch (error) {
      console.error(error);
    }
  })

  $(window).on('click', (e) => {
    const $target = $(e.target);

    if ($target.hasClass('noty-btn') || $target.closest('.notifications').length) {
      return;
    }

    if ($('.notifications').hasClass('show')) {
      $('.notifications').toggleClass('show');
    }
  });

  $('#close').on('click', () => {
    if ($('.notifications').hasClass('show')) {
      $('.notifications').toggleClass('show');
    }
  });

  $('#clear-history').on('click', async () => {
    const url = 'http://192.168.3.9:5000/api/laporan/clear-history';
    try {
      await $.post(url);
    } catch (error) {
      console.error(error);
    }
  })
}

function downloadFile(url) {
  return new Promise(async (resolve, reject) => {
    try {
      const $link = $('<iframe></iframe>')
        .attr({
          'src': url,
        })
        .css({
          'visibility': 'hidden'
        });

      $link.appendTo('body');

      $link.on('load', (e) => {
        $(e.currentTarget).remove();
      });

      resolve();
    } catch (error) {
      reject(error);
    }
  });
}

function pushNewProcess(process) {
  $('.noty-info').attr('data-empty', 'false')

  if ($('.noty-list').children().length === 5) {
    $('.noty-list').children().last().remove();
  }

  const $noty = $notyList.clone();

  $noty.html((_, oldHtml) => {
    return oldHtml.replace('{description}', (process.description ?? 'LAPORAN'))
  })

  $noty.attr({
    'id': `process_${process.bgpid}`,
    'data-bgpid': process.bgpid,
  });

  if (parseInt(process.progress) < 100) {
    $noty.find('.finish').hide();
    $noty.find('.on-progress').show();
    $noty.prependTo('.noty-list');

    return;
  }

  $noty.find('.finish').show();
  $noty.find('.on-progress').hide();

  $noty.prependTo('.noty-list');
  return;
}

async function getBackgroundProcess() {

  if ($('.noty-list').length > 0) {
    $('.noty-list').html('');
  }

  const url = "http://192.168.3.9:5000/api/laporan/process";

  try {
    let { data } = await $.get(url);
    
    if (!data) {
      $('.noty-info').html(`<i class="fa fa-info-circle"></i> &nbsp; Tidak ada laporan.`).attr('data-empty', 'true');
      return
    }

    data.forEach((process) => {
      const $noty = $notyList.clone();

      $noty.html((_, oldHtml) => {
        return oldHtml.replace('{description}', (process.description ?? 'LAPORAN'))
      })

      $noty.attr({
        'id': `process_${process.bgpid}`,
        'data-bgpid': process.bgpid,
      });

      if (parseInt(process.progress) < 100) {
        $noty.find('.finish').hide();
        $noty.find('.on-progress').show();
        $noty.appendTo('.noty-list');

        return;
      }

      if (process.downloaded) {
        $noty.find('.fa-download').css({ 'color': '#ddd' });
      } else {
        $noty.find('.noty-alert').css({ 'visibility': 'visible' });
      }

      $noty.find('.finish').show();
      $noty.find('.on-progress').hide();

      $noty.appendTo('.noty-list');
      return;
    });

    let visibleNotification = $('.noty-list').children().find('.noty-alert').filter((_, element) => $(element).css('visibility') === 'visible').length;

    if (visibleNotification > 0) {
      $('.noty-btn').find('.noty-alert').css({ 'visibility': 'visible' })
    }

  } catch (error) {
    console.error(error);
  }

}

