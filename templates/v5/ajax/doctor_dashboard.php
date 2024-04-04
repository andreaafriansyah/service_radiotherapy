<?php require_once("inc/init.php"); ?>
		
<!-- row -->
<div class="row">
	
	<!-- col -->
	<div class="col-xs-12 col-sm-7 col-md-7 col-lg-4">
		<h1 class="page-title txt-color-blueDark">
			
			<!-- PAGE HEADER -->
			<i class="fa-fw fa fa-home"></i> 
				Page Header 
			<span>>  
				Subtitle
			</span>
		</h1>
	</div>
	<!-- end col -->

</div>	
<!-- end row -->

<!-- row -->
<div class="row">

	<!-- a blank row to get started -->
	<div class="col-sm-12">

		<!-- your contents here -->
		<!-- row -->
		<div class="row">

			<div class="col-md-8">
				<div class="row">

					<div class="col-md-3">

						<div class="patient-count">
							<i class="fa fa-calendar color-blue"></i>
							<span class="count-number">10</span>
							<span class="count-title">Todays Appointment(s)</span>
						</div>

					</div>
					<div class="col-md-3">

						<div class="patient-count">
							<i class="fa fa-user-md color-orange"></i>
							<span class="count-number">12</span>
							<span class="count-title">Reffered to you</span>
						</div>

					</div>
					<div class="col-md-3">

						<div class="patient-count">
							<i class="fa fa-users color-red"></i>
							<span class="count-number">24</span>
							<span class="count-title">Patients in queue</span>
						</div>

					</div>
					<div class="col-md-3">

						<div class="patient-count">
							<i class="fa fa-check-circle-o color-green"></i>
							<span class="count-number">32</span>
							<span class="count-title">Already discharged</span>
						</div>

					</div>
				</div>
				<br>
				<div class="row">
					<div class="col-md-6">

						<article id="widget-grid">

						    <div class="jarviswidget clear" id="wid-id-0">

						        <header>
						        	<span class="widget-icon"> <i class="fa fa-users"></i> </span>
						            <h2>My Patients</h2>
						        </header><!-- widget div-->

						        <div>
						            <!-- widget edit box -->
						            <div class="jarviswidget-editbox">
						                <!-- This area used as dropdown edit box -->
						                <input class="form-control" type="text">
						            </div><!-- end widget edit box -->

						            <!-- widget content -->
						            <div class="widget-body">

										<canvas id="myChart" height="250"></canvas>
										<script>
											var ctx = document.getElementById("myChart").getContext('2d');
											var myChart = new Chart(ctx, {
											    type: 'bar',
											    data: {
											        labels: ["Dec 1", "Dec 2", "Dec 3", "Dec 4", "Dec 5", "Dec 6"],
											        datasets: [{
											            label: 'Rawat Jalan',
											            data: [125, 188, 25, 52, 83, 78],
											            backgroundColor: [
											                'rgba(255, 99, 132, 0.2)',
											                'rgba(54, 162, 235, 0.2)',
											                'rgba(255, 206, 86, 0.2)',
											                'rgba(75, 192, 192, 0.2)',
											                'rgba(153, 102, 255, 0.2)',
											                'rgba(255, 159, 64, 0.2)'
											            ],
											            borderColor: [
											                'rgba(255,99,132,1)',
											                'rgba(54, 162, 235, 1)',
											                'rgba(255, 206, 86, 1)',
											                'rgba(75, 192, 192, 1)',
											                'rgba(153, 102, 255, 1)',
											                'rgba(255, 159, 64, 1)'
											            ],
											            borderWidth: 0
											        }]
											    },
											    options: {
											        scales: {
											            yAxes: [{
											                ticks: {
											                    beginAtZero:true
											                }
											            }]
											        }
											    }
											});
										</script>



						            </div><!-- end widget content -->
						        </div><!-- end widget div -->
						    </div><!-- end widget -->

					    </article>

					</div>
					<div class="col-md-6">

						<article id="widget-grid">

						    <div class="jarviswidget clear" id="wid-id-1">

						        <header>
						        	<span class="widget-icon"> <i class="fa fa-files-o"></i> </span>
						            <h2>Results</h2>
						        </header><!-- widget div-->

						        <div>
						            <!-- widget edit box -->
						            <div class="jarviswidget-editbox">
						                <!-- This area used as dropdown edit box -->
						                <input class="form-control" type="text">
						            </div><!-- end widget edit box -->

						            <!-- widget content -->
						            <div class="widget-body">

						                <ul class="widget-listing">
						                	<li>
												<a href="#">
							                		<i class="fa fa-heartbeat background-red"></i>
							                		<span class="test-person">Andy Hasannudin, Tn.</span>
							                		<span class="test-date">December 12, 2017</span>
							                		<span class="test-name">Electrocardiography [ECG]</span>
						                		</a>
						                	</li>
						                	<li>
												<a href="#">
													<i class="fa fa-flask background-green"></i>
							                		<span class="test-person">Akhmad Hidayat, Tn.</span>
							                		<span class="test-date">December 12, 2017</span>
							                		<span class="test-name">Diplococcus gram negatif (-) Ekstraselluler</span>
						                		</a>
						                	</li>
						                	<li>
												<a href="#">
													<i class="fa fa-flask background-green"></i>
							                		<span class="test-person">Rahmat Riyadi, Tn.</span>
							                		<span class="test-date">December 12, 2017</span>
							                		<span class="test-name">Diplococcus gram negatif (-) Ekstraselluler</span>
						                		</a>
						                	</li>
						                	<li>
						                		<a href="#">
													<i class="fa fa-flask background-green"></i>
							                		<span class="test-person">Asep Maulana Putra, Tn.</span>
							                		<span class="test-date">December 12, 2017</span>
							                		<span class="test-name">Diplococcus gram negatif (-) Ekstraselluler</span>
						                		</a>
						                	</li>
						                	<li>
												<a href="#">
													<i class="fa fa-street-view background-orange"></i>
							                		<span class="test-person">Rohman Rijabi, Tn.</span>
							                		<span class="test-date">December 12, 2017</span>
							                		<span class="test-name">CT Scan - Upper Abdomen - Non Contrast</span>
						                		</a>
						                	</li>
						                	<li>
												<a href="#">
													<i class="fa fa-heartbeat background-red"></i>
							                		<span class="test-person">Rifky Nurwahidin, Tn.</span>
							                		<span class="test-date">December 12, 2017</span>
							                		<span class="test-name">Electrocardiography [ECG]</span>
						                		</a>
						                	</li>
						                </ul>

						            </div><!-- end widget content -->
						        </div><!-- end widget div -->
						    </div><!-- end widget -->

					    </article>

					</div>
				</div>
			</div>
			<div class="col-md-4">

				<article id="widget-grid">

				    <div class="jarviswidget clear" id="wid-id-2">

				        <header>
				        	<span class="widget-icon"> <i class="fa fa-table"></i> </span>
				            <h2>Notification</h2>
				        </header><!-- widget div-->

				        <div>

				            <!-- widget content -->
				            <div class="widget-body">

				                <ul class="widget-listing">
				                	<li>
										<a href="#">
					                		<i class="fa fa-envelope color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
										<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
				                		<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
										<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Salma Happy, AMD, Keb.</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
										<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                </ul>
								
								<div class="showall">
									<a href="#">show all</a>
								</div>

							</div>

				            <div class="widget-body">

				                <ul class="widget-listing">
				                	<li>
										<a href="#">
					                		<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
										<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
				                		<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
										<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Salma Happy, AMD, Keb.</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                	<li>
										<a href="#">
											<i class="fa fa-bullhorn color-orange"></i>
					                		<span class="test-person">Akhmad Riyadi, dr. SpPD</span>
					                		<span class="test-name">Selamat Siang dok, berkenaan dengan hasil lab dua hari yang lalu</span>
				                		</a>
				                	</li>
				                </ul>

								<div class="showall">
									<a href="#">show all</a>
								</div>

				            </div><!-- end widget content -->
				        </div><!-- end widget div -->
				    </div><!-- end widget -->

			    </article>

			</div>
				
		</div>
		<!-- end row -->

		
	</div>
		
</div>

<!-- end row -->

<script type="text/javascript">
	
	/* DO NOT REMOVE : GLOBAL FUNCTIONS!
	 *
	 * pageSetUp(); WILL CALL THE FOLLOWING FUNCTIONS
	 *
	 * // activate tooltips
	 * $("[rel=tooltip]").tooltip();
	 *
	 * // activate popovers
	 * $("[rel=popover]").popover();
	 *
	 * // activate popovers with hover states
	 * $("[rel=popover-hover]").popover({ trigger: "hover" });
	 *
	 * // activate inline charts
	 * runAllCharts();
	 *
	 * // setup widgets
	 * setup_widgets_desktop();
	 *
	 * // run form elements
	 * runAllForms();
	 *
	 ********************************
	 *
	 * pageSetUp() is needed whenever you load a page.
	 * It initializes and checks for all basic elements of the page
	 * and makes rendering easier.
	 *
	 */

	pageSetUp();
	
	/*
	 * ALL PAGE RELATED SCRIPTS CAN GO BELOW HERE
	 * eg alert("my home function");
	 * 
	 * var pagefunction = function() {
	 *   ...
	 * }
	 * loadScript("js/plugin/_PLUGIN_NAME_.js", pagefunction);
	 * 
	 * TO LOAD A SCRIPT:
	 * var pagefunction = function (){ 
	 *  loadScript(".../plugin.js", run_after_loaded);	
	 * }
	 * 
	 * OR you can load chain scripts by doing
	 * 
	 * loadScript(".../plugin.js", function(){
	 * 	 loadScript("../plugin.js", function(){
	 * 	   ...
	 *   })
	 * });
	 */
	
	// pagefunction
	
	var pagefunction = function() {
		// clears the variable if left blank
	};
	
	// end pagefunction
	
	// run pagefunction
	pagefunction();
	
</script>
