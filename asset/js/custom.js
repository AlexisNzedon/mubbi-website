var site = {url:"https://mubbi.com.ng"};
var cities = {
    "Abia":["Aba North","Aba South","Arochukwu","Bende","Ikwuano","Isiala Ngwa North","Isiala Ngwa South","Isuikwato","Obi Nwa","Ohafia","Osisioma","Ngwa","Ugwunagbo","Ukwa East","Ukwa West","Umuahia North","Umuahia South","Umu Neochi"],
    "Adamawa":["Demsa","Fufore","Ganaye","Gireri","Gombi","Guyuk","Hong","Jada","Lamurde","Madagali","Maiha","Mayo Belwa","Michika","Mubi North","Mubi South","Numan","Shelleng","Song","Toungo","Yola North","Yola South"],
    "Anambra":["Aguata","Anambra East","Anambra West","Anaocha","Awka North","Awka South","Ayamelum","Dunukofia","Ekwusigo","Idemili North","Idemili south","Ihiala","Njikoka","Nnewi North","Nnewi South","Ogbaru","Onitsha North","Onitsha South","Orumba North","Orumba South","Oyi"],
    "Akwa Ibom":["Abak","Eastern Obolo","Eket","Esit Eket","Essien Udim","Etim Ekpo","Etinan","Ibeno","Ibesikpo Asutan","Ibiono Ibom","Ika","Ikono","Ikot Abasi","Ikot Ekpene","Ini","Itu","Mbo","Mkpat Enin","Nsit Atai","Nsit Ibom","Nsit Ubium","Obot Akara","Okobo","Onna","Oron","Oruk Anam","Udung Uko","Ukanafun","Uruan","Urue Offong Oruko ","Uyo"],
    "Bauchi":["Alkaleri","Bauchi","Bogoro","Damban","Darazo","Dass","Ganjuwa","Giade","Itas Gadau","Jama are","Katagum","Kirfi","Misau","Ningi","Shira","Tafawa Balewa","Toro","Warji","Zaki"],
    "Bayelsa":["Brass","Ekeremor","Kolokuma Opokuma","Nembe","Ogbia","Sagbama","Southern Jaw","Yenegoa"],
    "Benue":["Ado","Agatu","Apa","Buruku","Gboko","Guma","Gwer East","Gwer West","Katsina Ala","Konshisha","Kwande","Logo","Makurdi","Obi","Ogbadibo","Oju","Okpokwu","Ohimini","Oturkpo","Tarka","Ukum","Ushongo","Vandeikya"],
    "Borno":["Abadam","Askira Uba","Bama","Bayo","Biu","Chibok","Damboa","Dikwa","Gubio","Guzamala","Gwoza","Hawul","Jere","Kaga","Kala Balge","Konduga","Kukawa","Kwaya Kusar","Mafa","Magumeri","Maiduguri","Marte","Mobbar","Monguno","Ngala","Nganzai","Shani"],
    "Cross River":["Akpabuyo","Odukpani","Akamkpa","Biase","Abi","Ikom","Yarkur","Odubra","Boki","Ogoja","Yala","Obanliku","Obudu","Calabar South","Etung","Bekwara","Bakassi","Calabar Municipality"],
    "Delta":["Oshimili","Aniocha","Aniocha South","Ika South","Ika North East","Ndokwa West","Ndokwa East","Isoko south","Isoko North","Bomadi","Burutu","Ughelli South","Ughelli North","Ethiope West","Ethiope East","Sapele","Okpe","Warri North","Warri South","Uvwie","Udu","Warri Central","Ukwani","Oshimili North","Patani"],
    "Ebonyi":["Afikpo South","Afikpo North","Onicha","Ohaozara","Abakaliki","Ishielu","lkwo","Ezza","Ezza South","Ohaukwu","Ebonyi","Ivo"],
    "Enugu":["Enugu South","Igbo Eze South","Enugu North","Nkanu","Udi Agwu","Oji River","Ezeagu","IgboEze North","Isi Uzo","Nsukka","Igbo Ekiti","Uzo Uwani","Enugu Eas","Aninri","Nkanu East","Udenu"],
    "Edo":["Esan North East","Esan Central","Esan West","Egor","Ukpoba","Central","Etsako Central","Igueben","Oredo","Ovia SouthWest","Ovia South East","Orhionwon","Uhunmwonde","Etsako East","Esan South East"],
    "Ekiti":["Ado","Ekiti East","Ekiti West","Emure Ise Orun","Ekiti South West","Ikare","Irepodun","Ijero,","Ido Osi","Oye","Ikole","Moba","Gbonyin","Efon","Ise Orun","Ilejemeje"],
    "Abuja":["Abaji","AMAC","Bwari","Gwagwalada","Kuje","Kwali"],
    "Gombe":["Akko","Balanga","Billiri","Dukku","Kaltungo","Kwami","Shomgom","Funakaye","Gombe","Nafada Bajoga","Yamaltu Delta"],
    "Imo":["Aboh Mbaise","Ahiazu Mbaise","Ehime Mbano","Ezinihitte","Ideato North","Ideato South","Ihitte Uboma","Ikeduru","Isiala Mbano","Isu","Mbaitoli","Mbaitoli","Ngor Okpala","Njaba","Nwangele","Nkwerre","Obowo","Oguta","Ohaji Egbema","Okigwe","Orlu","Orsu","Oru East","Oru West","Owerri Municipal","Owerri North","Owerri West"],
    "Jigawa":["Auyo","Babura","Birni Kudu","Biriniwa","Buji","Dutse","Gagarawa","Garki","Gumel","Guri","Gwaram","Gwiwa","Hadejia","Jahun","Kafin Hausa","Kaugama Kazaure","Kiri Kasamma","Kiyawa","Maigatari","Malam Madori","Miga","Ringim","Roni","Sule Tankarkar","Taura","Yankwashi"],
    "Kaduna":["Birni Gwari","Chikun","Giwa","Igabi","Ikara","jaba","Jema a","Kachia","Kaduna North","Kaduna South","Kagarko","Kajuru","Kaura","Kauru","Kubau","Kudan","Lere","Makarfi","Sabon Gari","Sanga","Soba","Zango Kataf","Zaria"],
    "Kano":["Ajingi","Albasu","Bagwai","Bebeji","Bichi","Bunkure","Dala","Dambatta","Dawakin Kudu","Dawakin Tofa","Doguwa","Fagge","Gabasawa","Garko","Garum","Mallam","Gaya","Gezawa","Gwale","Gwarzo","Kabo","Kano Municipal","Karaye","Kibiya","Kiru","kumbotso","Kunchi","Kura","Madobi","Makoda","Minjibir","Nasarawa","Rano","Rimin Gado","Rogo","Shanono","Sumaila","Takali","Tarauni","Tofa","Tsanyawa","Tudun Wada","Ungogo","Warawa","Wudil"],
    "Katsina":["Bakori","Batagarawa","Batsari","Baure","Bindawa","Charanchi","Dandume","Danja","Dan Musa","Daura","Dutsi","Dutsin Ma","Faskari","Funtua","Ingawa","Jibia","Kafur","Kaita","Kankara","Kankia","Katsina","Kurfi","Kusada","Mai Adua","Malumfashi","Mani","Mashi","Matazuu","Musawa","Rimi","Sabuwa","Safana","Sandamu","Zango"],
    "Kebbi":["Aleiro","Arewa Dandi","Argungu","Augie","Bagudo","Birnin Kebbi","Bunza","Dandi","Fakai","Gwandu","Jega","Kalgo","Koko Besse","Maiyama","Ngaski","Sakaba","Shanga","Suru","Wasagu Danko","Yauri","Zuru"],
    "Kogi":["Adavi","Ajaokuta","Ankpa","Bassa","Dekina","Ibaji","Idah","Igalamela Odolu","Ijumu","Kabba Bunu","Kogi","Lokoja","Mopa Muro","Ofu","Ogori Mangongo","Okehi","Okene","Olamabolo","Omala","Yagba East","Yagba West"],
    "Kwara":["Asa","Baruten","Edu","Ekiti","Ifelodun","Ilorin East","Ilorin West","Irepodun","Isin","Kaiama","Moro","Offa","Oke Ero","Oyun","Pategi"],
    "Lagos":["Agege","Ajeromi Ifelodun","Alimosho","Amuwo Odofin","Apapa","Badagry","Epe","Eti Osa","Ibeju Lekki","Ifako Ijaye","Ikeja","Ikorodu","Kosofe","Lagos Island","Lagos Mainland","Mushin","Ojo","Oshodi Isolo","Shomolu","Surulere"],
    "Nasarawa":["Akwanga","Awe","Doma","Karu","Keana","Keffi","Kokona","Lafia","Nasarawa","Nasarawa Eggon","Obi","Toto","Wamba"],
    "Niger":["Agaie","Agwara","Bida","Borgu","Bosso","Chanchaga","Edati","Gbako","Gurara","Katcha","Kontagora","Lapai","Lavun","Magama","Mariga","Mashegu","Mokwa","Muya","Pailoro","Rafi","Rijau","Shiroro","Suleja","Tafa","Wushishi"],
    "Ogun":["Abeokuta North","Abeokuta South","Ado Odo Ota","Egbado North","Egbado South","Ewekoro","Ifo","Ijebu East","Ijebu North","Ijebu North East","Ijebu Ode","Ikenne","Imeko Afon","Ipokia","Obafemi Owode","Ogun Waterside","Odeda","Odogbolu","Remo North","Shagamu"],
    "Ondo":["Akoko North East","Akoko North West","Akoko South Akure East","Akoko South West","Akure North","Akure South","Ese Odo","Idanre","Ifedore","Ilaje","Ile Oluji","Okeigbo","Irele","Odigbo","Okitipupa","Ondo East","Ondo West","Ose","Owo"],
    "Osun":["Aiyedade","Aiyedire","Atakumosa East","Atakumosa West","Boluwaduro","Boripe","Ede North","Ede South","Egbedore","Ejigbo","Ife Central","Ife East","Ife North","Ife South","Ifedayo","Ifelodun","Ila","Ilesha East","Ilesha West","Irepodun","Irewole","Isokan","Iwo","Obokun","Odo Otin","Ola Oluwa","Olorunda","Oriade","Orolu","Osogbo"],
    "Oyo":["Afijio","Akinyele","Atiba","Atigbo","Egbeda","Ibadan Central","Ibadan North","Ibadan North West","Ibadan South East","Ibadan South West","Ibarapa Central","Ibarapa East","Ibarapa North","Ido","Irepo","Iseyin","Itesiwaju","Iwajowa","Kajola","Lagelu Ogbomosho North","Ogbmosho South","Ogo Oluwa","Olorunsogo","Oluyole","Ona Ara","Orelope","Ori Ire","Oyo East","Oyo West","Saki East","Saki West","Surulere"],
    "Plateau":["Barikin Ladi","Bassa","Bokkos","Jos East","Jos North","Jos South","Kanam","Kanke","Langtang North","Langtang South","Mangu","Mikang","Pankshin","Qua an Pan","Riyom","Shendam","Wase"],
    "Rivers":["Abua Odual","Ahoada East","Ahoada West","Akuku Toru","Andoni","Asari Toru","Bonny","Degema","Emohua","Eleme","Etche","Gokana","Ikwerre","Khana","Obia Akpor","Ogba Egbema Ndoni","Ogu Bolo","Okrika","Omumma","Opobo Nkoro","Oyigbo","Port Harcourt","Tai"],
    "Sokoto":["Binji","Bodinga","Dange shnsi","Gada","Goronyo","Gudu","Gawabawa","Illela","Isa","Kware","kebbe","Rabah","Sabon birni","Shagari","Silame","Sokoto North","Sokoto South","Tambuwal","Tqngaza","Tureta","Wamako","Wurno","Yabo"],
    "Taraba":["Ardo kola","Bali","Donga","Gashaka","Cassol","Ibi","Jalingo","Karin Lamido","Kurmi","Lau","Sardauna","Takum","Ussa","Wukari","Yorro","Zing"],
    "Yobe":["Bade","Bursari","Damaturu","Fika","Fune","Geidam","Gujba","Gulani","Jakusko","Karasuwa","Karawa","Machina","Nangere","Nguru Potiskum","Tarmua","Yunusari","Yusufari"],
    "Zamfara":["Anka","Bakura","Birnin Magaji","Bukkuyum","Bungudu","Gummi","Gusau","Kaura","Namoda","Maradun","Maru","Shinkafi","Talata Mafara","Tsafe","Zurmi"]};

toastr.options={"closeButton": true,"debug": false,"newestOnTop": true,"progressBar": true,"positionClass": "toast-top-right","preventDuplicates": false,"onclick": null,"showDuration": "300","hideDuration": "1000","timeOut": "5000","extendedTimeOut": "3000","showEasing": "swing","hideEasing": "linear","showMethod": "fadeIn","hideMethod": "fadeOut"}

function feedSelect(inputname,arrname){
	const arr = eval(arrname);
	$("select[name='"+inputname+"'] > *").slice(1).remove().append("<option style='display:none;'></option>");
	var brandInput = $("select[name='"+arrname+"']");
	var brand = brandInput.find(":selected").val();
	if (brand !== '') {
		for (i = 0; i < arr[brand].length; i++) {
			$("select[name='"+inputname+"']").append($("<option></option>").text(arr[brand][i]));
		}
		$("select[name='"+inputname+"']").selectpicker('refresh');
	}
}

function naira(m){
	return new Intl.NumberFormat('en-NG',{style: 'currency',currency: 'NGN'}).format(m).slice(0, -3);
}

$(document).ready(function(){

	if ($(".input-price").length) {
		$('.input-price').mask('#,##0', {reverse: true, maxlength: false});
		$('.input-price').on('keyup', function(e) {
			this.value = this.value.replace(/^0+/, '');
		}).trigger('keyup');
	}

	// Append csrf token to form data
	function request(formData) {
		var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
		if(csrfMetaTag) {
			formData += '&csrf_token='+csrfMetaTag.getAttribute('content');
		}
		return formData;
	}

	function getrow(tb,col,id){
    	var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    	var csrf = csrfMetaTag.getAttribute('content');
    	return new Promise((resolve, reject) => {
	        $.ajax({
	            type: "POST",
	            url: site.url + "/asset/php/User.php?action=get-row",
	            data: { csrf_token: csrf, tb: tb, id: id, col: col },
	            cache: false,
	            dataType: "JSON",
	            success: function (response) {
	                resolve(response);
	            },
	            error: function (error) {
	                reject(error);
	            }
	        });
	    });
    }

	$(document).on('submit','#subForm', function(e){
        e.preventDefault();
        formdata = request($(this).serialize());
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Registering for Newsletter',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/Auth.php?action=subscribe',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
                        var timeDiff = timeEnd - timeStart;
                        var tout = 0;
                        if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                            Swal.close();
    			            if (response.status == 'success') {
    			                swal({type:'success',confirmButtonText:'Continue',title:'Newsletter Subscribed!',html:response.msg}).then((result)=>{
    			                	window.location.href = site.url+'/';
    			                });
    			            } else if(response.status == 'error') {
    			                swal({type:'error',title:'Error Notice!',html: "<p>"+response.msg+"</p>",});
    			            }
    		            }, tout);
                    },error: function(){
                        toastr.error(response.msg,'Error Notice!');
                    }
                });
            },allowOutsideClick:false,html: "<hr>Validating subscription request, please wait..."
        });
    });

	$(document).on('click', '.searchBtn', function(e) {
        e.preventDefault();
        var kw = $.trim($("input[name='search-input']").val());
        var kw2 = $.trim($("input[name='search-input2']").val());
        if (kw == '') {
        	kw = kw2;
        }
		let outputStr = '';
		for (let i = 0; i < kw.length; i++) {
		    if (kw[i] === ' ') {
		        outputStr += '_';
		    } else {
		        outputStr += kw[i];
		    }
		}
		if (outputStr != '') {
	        window.location.href = site.url+'/search/'+outputStr;
		}
    });

    $(document).on('submit', '.searchForm', function(e) {
        e.preventDefault();
        var kw = $.trim($("input[name='search-input']").val());
        var kw2 = $.trim($("input[name='search-input2']").val());
        if (kw == '') {
        	kw = kw2;
        }
		let outputStr = '';
		for (let i = 0; i < kw.length; i++) {
		    if (kw[i] === ' ') {
		        outputStr += '_';
		    } else {
		        outputStr += kw[i];
		    }
		}
		if (outputStr != '') {
	        window.location.href = site.url+'/search/'+outputStr;
		}
    });

	// Login script
	$(document).on('submit', '#loginForm', function(e) {
        e.preventDefault();
        var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Account Login',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/Auth.php?action=login-account',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
	                    	switch(response.code) {
								case 0:
									swal({type:'success',showConfirmButton:false,title:'Login Successful',html: "<p>Please wait, redirecting...</p>",});
									setTimeout(function() {
										if (response.type == 'business') {
											if ($("input[name='login_page']").length) {
												window.location.href = site.url+'/en/vendor/';
											} else{
												window.location.href = '';
											}
										} else {
											if ($("input[name='login_page']").length) {
												window.location.href = site.url+'/en/account/';
											} else{
												window.location.href = '';
											}
										}
									}, 2000);
									break;
								case 1:
									Swal.close();toastr.error('Incorrect username or password','Error Notice!');
									break;
								case 2:
									Swal.close();toastr.error('Account not found. Please check your email','Error Notice!');
									break;
								case 3:
									Swal.close();toastr.error('You have exceeded the max number of login attempts per hour. Try again in an hour','Error Notice!');
									break;
								case 4:
									swal({type:'warning',title:'Validation Error',html: "<p>Account error, Please contact support",});
									break;
								default:
									Swal.close();toastr.error('An unknown error occurred. Please try again later','Error Notice!');
							}
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Validating credentials, please wait..."
        });
    });

    $(document).on('submit', '#activationForm', function(e) {
        e.preventDefault();
        formdata = request($(this).serialize());
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Account Activation',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/User.php?action=activate',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        Swal.close();
				            if (response.status == 'success') {
				                swal({type:'success',showConfirmButton:false,title:'Activation Code Validated',html:response.msg});
				                setTimeout(function() {
									window.location.href = site.url+'/en/vendor/';
								}, 2000);
				            } else if(response.status == 'error') {
				                toastr.error(response.msg,'Error Notice!');
				            }
			            }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Validating code, please wait..."
        });
    });

    $(document).on('click', '#resendActivationCode', function(e) {
        e.preventDefault();
        var formData = new FormData();
    	formData = request(formData);
    	swal({ type: 'info',title:'Resend Activation Code',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/User.php?action=resend-activation-code',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formData,
                    success: function(response){
                		if (response.status == 'error') {
                    		swal({type:'error',title:'Failed To Send Code!',html: "<p>"+response.msg+"</p>",});
                    	} else {
                    		swal({type:'success',title:'Activation Code Sent!',html: "<p>"+response.msg+"</p>",});
                    	}
                    }
                });
            },allowOutsideClick:false,html: "<hr>Fetching account activation code, please wait..."
        });
    });

    $(document).on('click', '#register-business', function(e){
    	e.preventDefault();
    	swal({
            type:'warning',
            title:'Create A Business Account',
            confirmButtonText:'Continue',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            html: `<p>Click continue if you want to create a business account.</p>`,
        }).then((result)=>{
            if (result.value) {
		        window.location.href = site.url+'/become-seller';
            }
        });
    });

	// Register script
    $(document).on('submit', '#registerForm', function(e) {
        e.preventDefault();
        formdata = request($(this).serialize());
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'New Account',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/Auth.php?action=new-account',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type:'error',title:'Registration Failed!',html: "<p>"+response.msg+"</p>",});
	                        	} else {
	                        		document.getElementById('registerForm').reset();
	                        		swal({type:'success',title:'Registration Successful!',html: "<p>"+response.msg+"</p>",});
		                            setTimeout(function() {
		                            	if (response.type == 'business') {
											window.location.href = site.url+'/en/vendor';
										} else {
											window.location.href = site.url+'/en/account';
										}
		                        	}, 1000);
	                        	}
	                        }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Creating your account, please wait..."
        });
    });

    $(document).on('submit', '#accSwitchForm', function(e) {
        e.preventDefault();
        formdata = request($(this).serialize());
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Change Account',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/User.php?action=switch-account',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
                        	if (response.status == 'error') {
                        		swal({type:'error',title:'Account Switch Failed!',html: "<p>"+response.msg+"</p>",});
                        	} else {
                        		swal({type:'success',title:'Account Switch Successful!',html: "<p>"+response.msg+"</p>",});
	                            setTimeout(function() {
									window.location.href = site.url+'/en/vendor';
	                        	}, 1000);
                        	}
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Creating your account, please wait..."
        });
    });

    $(document).on('change', '#toggle', function(e) {
        e.preventDefault();
    	var status = $(this).is(":checked");
    	if(status)
    		$(this).val(1);
    	else
    		$(this).val(0);
    });

    $(document).on('submit', '#resendEmailCode', function(e) {
        e.preventDefault();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'New Account',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/asset/php/Auth.php?action=send-validate-email',
                    type: 'POST',cache: false,dataType: 'JSON',
                    data: formdata,
                    success: function(response){
                        switch(response.code) {
							case 0:
								swal({type:'success',title:'Validation Link Sent',html: "<p>Email Sent. Check your email and click the link in the email to validate your email.</p>",});
								break;
							case 1:
								Swal.close();toastr.error('Failed to send email. Please try again later.');
								break;
							case 2:
								Swal.close();toastr.error('Failed to insert request into database. Please try again later.');
								break;
							case 3:
								Swal.close();toastr.error('You have exceeded your number of allowed validation requests per day');
								break;
							case 4:
								Swal.close();toastr.error('The user with this email is already validated');
								break;
							case 5:
								Swal.close();toastr.error('A user with this email does not exist');
								break;
							case 6:
								Swal.close();toastr.error('Failed to connect to database. Please try again later.');
								break;
							default:
								Swal.close();toastr.error('An unknown error occurred. Please try again later.');
						}
                    }
                });
            },allowOutsideClick:false,html: "<hr>Creating your account, please wait..."
        });
    });

    $(document).on('click', '#log-out', function(e) {
    	e.preventDefault();
    	var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    	var csrf = csrfMetaTag.getAttribute('content');
    	swal({
            type:'warning',
            title:'Logout From Account',
            confirmButtonText:'Logout',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            html: `<p>Confirm you want to logout from your account!</p>`,
        }).then((result)=>{
            if (result.value) {
		        $.ajax({
		            url: site.url+'/asset/php/Auth.php?action=logout-user',
		            type: 'POST',cache: false,dataType: 'JSON',data: {csrf_token:csrf},
		            success: function(response){
						if(response.code === 0) {
							localStorage.clear();
							setTimeout(function() {
								window.location.href = site.url;
							}, 500);
						}
		            }
		        });
            }
        });
    });

    $(document).on('click', '.bizLogo', function(){
    	$('#biz-logo').attr('name', $(this).attr('id'));
    	$('#biz-logo').click();
    });

    $(document).on('change', '#biz-logo', async function(e){
        e.preventDefault();
        var pic = $('#biz-logo').prop('files')[0];
        var form_data = new FormData();
        const csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
        var imagefile = pic.type;
        var match= ["image/jpeg","image/png","image/jpg"];
        if(!((imagefile==match[0]) || (imagefile==match[1]) || (imagefile==match[2]))) {
            swal('Image Error','Please select a valid image file','error');
        } else if((pic.size/1000000) > 5.5){
            swal('Image Error','Image size is more than 5MB','error');
        } else {
        	const compressedFile = await compressImage(this.files[0], {quality:0.9,type:'image/jpeg',w:500,h:500});
        	form_data.append('photo',compressedFile);
        	form_data.append('id',$(this).attr('name'));
        	form_data.append('csrf_token',csrfMetaTag.getAttribute('content'));
            var reader = new FileReader();
            reader.onload = function(e) {
                data = '<br><img src="'+reader.result+'" width="100%"><br><br>';
                swal({
                    position:'top',
                    title:'Confirm Business Logo',
                    confirmButtonText:'Confirm',
                    reverseButtons:true,
                    showCancelButton:true,
                    cancelButtonColor:'#ff6666',
                    cancelButtonText:'Cancel',
                    html: data,
                }).then((result)=>{
                	$('#biz-logo').val('');
                    if (result.value) {
                    	swal({ type: 'info',title:'Business Logo Upload',html:'Uploading business logo, please wait...<br><br><div class="progress" style="height:25px;"><div class="progress-bar" style="width:0%;"></div></div>',onBeforeOpen: () => { Swal.showLoading();
	                    	$.ajax({
			                    type: 'POST', url: site.url+'/asset/php/User.php?action=biz-logo',data:form_data,cache:false,dataType:'JSON',contentType:false,processData:false,
			                    xhr: function() {
                                    var xhr = new window.XMLHttpRequest();
                                    xhr.upload.addEventListener("progress", function(evt) {
                                        if (evt.lengthComputable) {
                                            var percentComplete = Math.min((evt.loaded / evt.total) * 100, 100).toFixed(2);
                                            $('.progress-bar').css('width', percentComplete + '%');
                                            $('.progress-bar').text(percentComplete + '%');
                                        }
                                    }, false);
                                    return xhr;
                                },
			                    success: function(response){
		                        	if (response.status == 'error') {
		                        		swal({type:'error',title:'Business Logo Failed!',html: "<p>"+response.msg+"</p>",});
		                        	} else {
		                        		$('#biz-table').load(location.href + " #biz-table>*", "");
		                        		swal({type:'success',title:'Upload Successful!',html: "<p>"+response.msg+"</p>",});
		                        	}
			                    }
			                });
						},allowOutsideClick:false
				        });
                    }
                });
            }
            reader.readAsDataURL(compressedFile);
        }
    });

    $(document).on('click', '.bizBanner', function(){
    	$('#biz-banner').attr('name', $(this).attr('id'));
    	$('#biz-banner').click();
    });

    $(document).on('change', '#biz-banner', async function(e){
        e.preventDefault();
        var pic = $('#biz-banner').prop('files')[0];
        var form_data = new FormData();
        const csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
        var imagefile = pic.type;
        var match= ["image/jpeg","image/png","image/jpg"];
        if(!((imagefile==match[0]) || (imagefile==match[1]) || (imagefile==match[2]))) {
            swal('Image Error','Please select a valid image file','error');
        } else if((pic.size/1000000) > 5.5){
            swal('Image Error','Image size is more than 5MB','error');
        } else {
        	const compressedFile = await compressImage(this.files[0], {quality:0.9,type:'image/jpeg',w:700,h:200});
        	form_data.append('photo',compressedFile);
        	form_data.append('id',$(this).attr('name'));
        	form_data.append('csrf_token',csrfMetaTag.getAttribute('content'));
            var reader = new FileReader();
            reader.onload = function(e) {
                data = '<br><img src="'+reader.result+'" width="100%"><br><br>';
                swal({
                    position:'top',
                    title:'Confirm Business Banner',
                    confirmButtonText:'Confirm',
                    reverseButtons:true,
                    showCancelButton:true,
                    cancelButtonColor:'#ff6666',
                    cancelButtonText:'Cancel',
                    html: data,
                }).then((result)=>{
                	$('#biz-banner').val('');
                    if (result.value) {
                    	swal({ type: 'info',title:'Business Banner Upload',html:'Uploading business banner, please wait...<br><br><div class="progress" style="height:25px;"><div class="progress-bar" style="width:0%;"></div></div>',onBeforeOpen: () => { Swal.showLoading();
	                    	$.ajax({
			                    type: 'POST', url: site.url+'/asset/php/User.php?action=biz-banner',data:form_data,cache:false,dataType:'JSON',contentType:false,processData:false,
			                    xhr: function() {
                                    var xhr = new window.XMLHttpRequest();
                                    xhr.upload.addEventListener("progress", function(evt) {
                                        if (evt.lengthComputable) {
                                            var percentComplete = Math.min((evt.loaded / evt.total) * 100, 100).toFixed(2);
                                            $('.progress-bar').css('width', percentComplete + '%');
                                            $('.progress-bar').text(percentComplete + '%');
                                        }
                                    }, false);
                                    return xhr;
                                },
			                    success: function(response){
		                        	if (response.status == 'error') {
		                        		swal({type:'error',title:'Business Banner Failed!',html: "<p>"+response.msg+"</p>",});
		                        	} else {
		                        		$('#biz-table').load(location.href + " #biz-table>*", "");
		                        		swal({type:'success',title:'Upload Successful!',html: "<p>"+response.msg+"</p>",});
		                        	}
			                    }
			                });
						},allowOutsideClick:false
				        });
                    }
                });
            }
            reader.readAsDataURL(compressedFile);
        }
    });

    $(document).on('submit', '#newBiz', function(e) {
    	e.preventDefault();
    	var formdata = new FormData(this);
        var timeStart = new Date().getTime();
        swal({type:'info',title:'New Business',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type: 'POST', url: site.url+'/asset/php/User.php?action=new-biz', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {	
                        	Swal.close();
			                if (response.status == "error") {
			                	swal({type:'error',title:response.msg})
			                }
			                if (response.status == "success") {
			                	document.getElementById('newBiz').reset();
			                	$('#biz-table').load(location.href + " #biz-table>*", "");
			                	$('body').removeClass('newbiz-hidden-sidebar-content');
			                	swal({type:'success',title:'Business Created!',html: "<p>"+response.msg+"</p>",});
			                }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Creating new business, please wait..."
        });
    });

    $(document).on('click', '.edit-biz', async function(e){
    	e.preventDefault();
    	var tb = $(this).attr('table');
    	var id = $(this).attr('uid');
    	var col = $(this).attr('col');
    	var timeStart = new Date().getTime();
    	swal({ type: 'info',title:'Edit Business',html:'<p>Getting business information, please wait...</p>',onBeforeOpen: async () => { Swal.showLoading();
    		try {
                var resp = await getrow(tb, col, id);
                if (resp) {
                    var timeEnd = new Date().getTime();
                    var timeDiff = timeEnd - timeStart;
                    var tout = 0;
                    if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function () {
                        Swal.close();
                        if (resp.status === "error") {
                            swal({ type: 'error', title: resp.msg });
                        } else if (resp.status === "success") {
                        	var data = resp.data;
                        	$('#editBiz input[name="biz"]').val(data.business);
                            $('#editBiz input[name="name"]').val(data.name);
                            $('#editBiz input[name="phone"]').val(data.phone);
                            $('#editBiz input[name="phone2"]').val(data.phone2);
                            $('#editBiz input[name="email"]').val(data.email);
							$('#editBiz input[name="address"]').val(data.address);
                            $('#editBiz textarea[name="desc"]').val(data.description);
							if (data.cart == 1) {
								$('#editBiz input[name="add_to_cart"]').prop('checked', true);
							} else {
								$('#editBiz input[name="add_to_cart"]').prop('checked', false);
							}
                            $('body').addClass('editbiz-hidden-sidebar-content');
                            updateCounter2(); // this is defined in the business page where the inputs are
                        }
                    }, tout);
                } else {
                	Swal.close();
	                swal({ type: 'error', title: 'Failed to retrieve business data.' });
                }
            } catch (error) {
                Swal.close();
                swal({ type: 'error', title: 'Failed to retrieve business data.' });
            }
        },allowOutsideClick:false
        });
    });

    $(document).on('submit', '#editBiz', function(e) {
    	e.preventDefault();
        var formdata = new FormData(this);
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Edit Business',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type: 'POST', url: site.url+'/asset/php/User.php?action=edit-biz', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type:'error',title:'Business Changes Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		$('#biz-table').load(location.href + " #biz-table>*", "");
	                        		$('body').removeClass('editbiz-hidden-sidebar-content');
	                        		swal({type:'success',title:'Business Changes Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Saving business changes, please wait..."
        });
	});

    $(document).on('click', '.bizLink', function(e) {
    	e.preventDefault();
    	var id = $(this).attr('id');
    	var err = false;
    	var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    	var csrf = csrfMetaTag.getAttribute('content');
    	(async () => {
			const {value:formValues} = await swal({
				type: 'question',
				title: 'Business Link',
				confirmButtonText:'Save Changes',
                reverseButtons:true,
                showCancelButton:true,
                cancelButtonColor:'#ff6666',
                cancelButtonText:'Cancel',
                allowOutsideClick:false,
                html:`<input id="s-input1" class="swal2-input" type="text" placeholder="Link to business" value="`+$(this).attr('slug')+`">
                	<label>Business link preview</label>
                	<input id="s-input2" class="swal2-input" type="disabled" disabled value="https://mubbi.com.ng/business/`+$(this).attr('slug')+`">`,
                focusConfirm:false,
				preConfirm: () => {
				    if ($('#s-input1').val() == '' || $('#s-input1').val().length < 2) {
				    	toastr.error('Business link too short','Error Notice!');
				    	err = true;
				    }
				}
			})
			if (formValues && err === false) {
				var timeStart = new Date().getTime();
				var link = $('#s-input1').val();
				swal({ type: 'info',title:'Creating business link, please wait...',onBeforeOpen: () => { Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=action-biz", data: {id:id,link:link,type:'link',csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg})
				                }
				                if (response.status == "success") {
				                	$('#biz-table').load(location.href + " #biz-table>*", "");
				                	swal({type:'success',title:'Business Link Created!',html: "<p>"+response.msg+"</p>",});
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
			}
		})()
    });

    $(document).on('click', '.copy-biz-link', function(e) {
    	e.preventDefault();
    	var link = $(this).attr('slug');
    	var temp = $("<input>");
		$("body").append(temp);
		temp.val(site.url+"/business/"+link).select();
		document.execCommand("copy");
		temp.remove();
		toastr.success('Business link copied successfully.','Link Copied!');
    });

    $(document).on('keyup', '#s-input1', function(e) {
    	e.preventDefault();
    	$(this).val($(this).val().replace(/[^A-Za-z0-9-]/g, ''));
    	str = $(this).val();
    	str = str.trim();
    	str = str.replace(/[^a-zA-Z0-9-\s]/g, '');
    	str = site.url+'/business/'+str.replace(/\s+/g, '-');
    	str = str.toLowerCase();
    	$('#s-input2').val(str);
    });

    $(document).on('keyup', '.number-only', function(e) {
    	e.preventDefault();
    	$(this).val($(this).val().replace(/[^0-9]/g, ''));
    }); 

	$(document).on('submit', '#newShop', function(e) {
    	e.preventDefault();
        var formdata = new FormData(this);
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'New Shop',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type: 'POST', url: site.url+'/asset/php/User.php?action=new-shop', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {	
                        	if (response.status == 'error') {
                        		swal({type:'error',title:'Shop Creation Failed!',html: "<p>"+response.msg+"</p>"});
                        	} else {
                        		document.getElementById('newShop').reset();
                        		$('#shop-table').load(location.href + " #shop-table>*", "");
                        		$('body').removeClass('newshop-hidden-sidebar-content');
                        		swal({type:'success',title:'Shop Creation Successful!',html: "<p>"+response.msg+"</p>"});
                        	}
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Creating your shop, please wait..."
        });
	});

	$(document).on('click', '.edit-shop', async function(e){
    	e.preventDefault();
    	var tb = $(this).attr('table');
    	var id = $(this).attr('uid');
    	var col = $(this).attr('col');
    	var timeStart = new Date().getTime();
    	swal({ type: 'info',title:'Edit Shop',html:'<p>Getting shop information, please wait...</p>',onBeforeOpen: async () => { Swal.showLoading();
    		try {
                var resp = await getrow(tb, col, id);
                if (resp) {
                    var timeEnd = new Date().getTime();
                    var timeDiff = timeEnd - timeStart;
                    var tout = 0;
                    if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function () {
                        Swal.close();
                        if (resp.status === "error") {
                            swal({ type: 'error', title: resp.msg });
                        } else if (resp.status === "success") {
                        	var data = resp.data;
                            $('#editShop input[name="shop"]').val(data.shop);
                            $('#editShop input[name="town"]').val(data.town);
                            $('#editShop input[name="phone"]').val(data.phone);
                            $('#editShop textarea[name="address"]').val(data.address);
                            $('#pState1').selectpicker('val', data.state);

                            $("#pCity1 > *").slice(1).remove();
							for (i = 0; i < cities[data.state].length; i++) {
								$("#pCity1").append($("<option></option>").text(cities[data.state][i]));
							}
							$('#pCity1').selectpicker('refresh');
                            $('#pCity1').selectpicker('val', data.lga);

                            $('body').addClass('editshop-hidden-sidebar-content');
                        }
                    }, tout);
                } else {
                	Swal.close();
	                swal({ type: 'error', title: 'Failed to retrieve shop data.' });
                }
            } catch (error) {
                Swal.close();
                swal({ type: 'error', title: 'Failed to retrieve shop data.' });
            }
        },allowOutsideClick:false
        });
    });

    $(document).on('submit', '#editShop', function(e) {
    	e.preventDefault();
        var formdata = new FormData(this);
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Edit Shop',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type: 'POST', url: site.url+'/asset/php/User.php?action=edit-shop', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type:'error',title:'Shop Changes Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		$('#shop-table').load(location.href + " #shop-table>*", "");
	                        		$('body').removeClass('editshop-hidden-sidebar-content');
	                        		swal({type:'success',title:'Shop Changes Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Saving shop changes, please wait..."
        });
	});

	$(document).on('click', '.edit-method', async function(e){
    	e.preventDefault();
    	var tb = $(this).attr('table');
    	var id = $(this).attr('uid');
    	var col = $(this).attr('col');
    	var timeStart = new Date().getTime();
    	var cnt = $(this).attr('idcnt');
    	swal({ type: 'info',title:'Edit Payment Method',html:'<p>Getting payment method information, please wait...</p>',onBeforeOpen: async () => {
    		Swal.showLoading();
    		try {
                var resp = await getrow(tb, col, id);
                if (resp) {
                    var timeEnd = new Date().getTime();
                    var timeDiff = timeEnd - timeStart;
                    var tout = 0;
                    if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function () {
                        Swal.close();
                        if (resp.status === "error") {
                            swal({ type: 'error', title: resp.msg });
                        } else if (resp.status === "success") {
                        	var data = resp.data;
                        	$('#editMethod input[name="idcnt"]').val(cnt);
                            $('#editMethod input[name="method"]').val(data.method);
                            $('#editMethod input[name="acc_number"]').val(data.account_number);
                            $('#editMethod input[name="acc_name"]').val(data.account_name);
                            $('#editMethod select[name="bank"]').selectpicker('val', data.bank);

                            $('body').addClass('editmethod-hidden-sidebar-content');
                        }
                    }, tout);
                } else {
                	Swal.close();
	                swal({ type: 'error', title: 'Failed to retrieve payment method data.' });
                }
            } catch (error) {
                Swal.close();
                swal({ type: 'error', title: 'Failed to retrieve payment method data.' });
            }
        },allowOutsideClick:false
        });
    });

    $(document).on('submit', '#editMethod', function(e) {
    	e.preventDefault();
        var formdata = new FormData(this);
        var timeStart = new Date().getTime();
        var cnt = $('#editMethod input[name="idcnt"]').val();
        swal({ type: 'info',title:'Edit Payment Method',onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({
                type: 'POST', url: site.url+'/asset/php/User.php?action=edit-method', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
                success: function(response){
                	var timeEnd = new Date().getTime();
                    var timeDiff = timeEnd - timeStart;
                    var tout = 0;
                    if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function() {
                        if ('error' in response) {
                            Swal.close();
                            $.each(response.error, function(index, msg) {
                                toastr.error(msg,'Error Notice!');
                            });
                        } else {
                        	if (response.status == 'error') {
                        		swal({type:'error',title:'Edit Payment Method Failed!',html: "<p>"+response.msg+"</p>"});
                        	} else {
                        		$('#method-section'+cnt).load(location.href + " #method-section"+cnt+">*", "");
                        		$('body').removeClass('editmethod-hidden-sidebar-content');
                        		swal({type:'success',title:'Edit Payment Method Successful!',html: "<p>"+response.msg+"</p>"});
                        	}
                        }
                    }, tout);
                }
            });
            },allowOutsideClick:false,html: "<hr>Saving payment method changes, please wait..."
        });
	});

	// add swal loading

	$(document).on('click', '.publishMethod', function(e) {
		e.preventDefault();
		var mid = $(this).attr('name');
		var cnt = $(this).attr('idcnt');
		swal({
			type:'question',
            position:'top',
            title:'Publish Payment Method',
            confirmButtonText:'Publish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm publish payment method, payment method information will be available to users.',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Publish Payment Method',onBeforeOpen: () => {
		            Swal.showLoading();
	                $.ajax({
			            url: site.url+'/asset/php/User.php?action=action-method',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'publish',id:mid},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Payment Method Publish Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#method-section'+cnt).load(location.href + " #method-section"+cnt+">*", "");
	                    		swal({type:'success',title:'Payment Method Publish Successful!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            }
			        });
		        },allowOutsideClick:false,html: "<hr>Publishing payment method, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '.unpublishMethod', function(e) {
		e.preventDefault();
		var mid = $(this).attr('name');
		var cnt = $(this).attr('idcnt');
		swal({
			type:'question',
            position:'top',
            title:'Unpublish Payment Method',
            confirmButtonText:'Unpublish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm unpublish payment method, payment method information will not be available to users.',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Unpublish Payment Method',onBeforeOpen: () => {
		            Swal.showLoading();
	                $.ajax({
			            url: site.url+'/asset/php/User.php?action=action-method',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'unpublish',id:mid},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Payment Method Unpublish Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#method-section'+cnt).load(location.href + " #method-section"+cnt+">*", "");
	                    		swal({type:'success',title:'Payment Method Unpublish Successful!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            }
			        });
		        },allowOutsideClick:false,html: "<hr>Unpublishing payment method, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '.deleteMethod', function(e) {
		e.preventDefault();
		var mid = $(this).attr('name');
		var cnt = $(this).attr('idcnt');
		swal({
			type:'question',
            position:'top',
            title:'Delete Payment Method',
            confirmButtonText:'Delete',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm delete payment method, payment method will be removed.',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Delete Payment Method',onBeforeOpen: () => {
		            Swal.showLoading();
	                $.ajax({
			            url: site.url+'/asset/php/User.php?action=action-method',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'delete',id:mid},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Payment Method Delete Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#method-section'+cnt).load(location.href + " #method-section"+cnt+">*", "");
	                    		swal({type:'success',title:'Payment Method Delete Successful!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            }
			        });
		        },allowOutsideClick:false,html: "<hr>Deleting payment method, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '.viewBiz', function(e) {
		e.preventDefault();
		var bizurl = $(this).attr('name');
		swal({
			type:'info',
            position:'top',
            title:'View Business Page',
            confirmButtonText:'View Business',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'View my business page as it will be shown to visitors',
        }).then((result)=>{
            if (result.value) {
                window.location.href = site.url+bizurl;
            }
        });
	});

	$(document).on('click', '.publishBiz', function(e) {
		e.preventDefault();
		var shopid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Publish Business',
            confirmButtonText:'Publish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm publish business, Visitors can search and find your business',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-biz',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'publish',id:shopid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Business Publish Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#biz-table').load(location.href + " #biz-table>*", "");
                    		swal({type:'success',title:'Business Publish Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.unpublishBiz', function(e) {
		e.preventDefault();
		var shopid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Unpublish Business',
            confirmButtonText:'Unpublish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm unpublish business, Visitors can no longer find your business',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-biz',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'unpublish',id:shopid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Business Unpublish Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#biz-table').load(location.href + " #biz-table>*", "");
                    		swal({type:'success',title:'Business Unpublish Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.deleteBiz', function(e) {
		e.preventDefault();
		var shopid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Delete Business',
            confirmButtonText:'Delete',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm delete business, this business will no longer be available to you and visitors',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-biz',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'delete',id:shopid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Business Delete Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#biz-table').load(location.href + " #biz-table>*", "");
                    		swal({type:'success',title:'Business Delete Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.publishShop', function(e) {
		e.preventDefault();
		var shopid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Publish Shop',
            confirmButtonText:'Publish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm publish shop, Visitors can search and find your business locations',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-shop',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'publish',id:shopid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Shop Publish Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#shop-table').load(location.href + " #shop-table>*", "");
                    		swal({type:'success',title:'Shop Publish Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.unpublishShop', function(e) {
		e.preventDefault();
		var shopid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Unpublish Shop',
            confirmButtonText:'Unpublish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm unpublish shop, Visitors can no longer find your business on this location',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-shop',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'unpublish',id:shopid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Shop Unpublish Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#shop-table').load(location.href + " #shop-table>*", "");
                    		swal({type:'success',title:'Shop Unpublish Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.deleteShop', function(e) {
		e.preventDefault();
		var shopid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Delete Shop',
            confirmButtonText:'Delete',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm delete shop, Visitors can no longer find your business on this location',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-shop',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'delete',id:shopid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Shop Delete Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#shop-table').load(location.href + " #shop-table>*", "");
                    		swal({type:'success',title:'Shop Delete Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('change', '.switch-shop', function(e) {
		e.preventDefault();
		var pid = $(this).attr('pid');
		var sid = $(this).attr('sid');
		var newval = 0;
		if ($(this).is(":checked")) {
			newval = 1;
		}
		swal({ type:'warning',title:'Edit Shop',onBeforeOpen: () => {
			Swal.showLoading();
			$.ajax({
	            url: site.url+'/asset/php/User.php?action=switch-shop',type:'POST',cache: false,dataType:'JSON',
	            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),pid:pid,sid:sid,new_value:newval},
	            success: function(response){
	            	if (response.status == 'error') {
	            		swal({type:'error',title:'Failed!',html: "<p>"+response.msg+"</p>"});
	            	} else {
	            		swal({type:'success',title:'Successful!',html: "<p>"+response.msg+"</p>"});
	            	}
	            }
	        });
			},allowOutsideClick:false,html: "<hr>Saving shop changes, please wait..."
		});
	});

	$(document).on('change', '.switch-pay-on-delivery', function(e) {
		e.preventDefault();
		var refid = $(this).attr('id');
		var id = $(this).attr('name');
		var status = $(this).attr('value');
		var newval = 0;
		if (status == 0) {
			newval = 1;
		}
		$.ajax({
            url: site.url+'/asset/php/User.php?action=switch-delivery',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id,status:status},
            success: function(response){
            	if (response.status == 'error') {
            		swal({type:'error',title:'Failed!',html: "<p>"+response.msg+"</p>"});
            	} else {
            		$('.checker'+refid+' .switch-pay-on-delivery').val(newval);
            		swal({type:'success',title:'Successful!',html: "<p>"+response.msg+"</p>"});
            	}
            }
        });
	});

	$(document).on('change', '.switch-free-shipping', function(e) {
		e.preventDefault();
		var refid = $(this).attr('id');
		var id = $(this).attr('name');
		var status = $(this).attr('value');
		var newval = 0;
		if (status == 0) {
			newval = 1;
		}
		$.ajax({
            url: site.url+'/asset/php/User.php?action=switch-shipping',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id,status:status},
            success: function(response){
            	if (response.status == 'error') {
            		swal({type:'error',title:'Failed!',html: "<p>"+response.msg+"</p>"});
            	} else {
            		$('.checker'+refid+' .switch-free-shipping').val(newval);
            		swal({type:'success',title:'Successful!',html: "<p>"+response.msg+"</p>"});
            	}
            }
        });
	});

	$(document).on('click', '.viewImage', function() {
	    var src = $(this).attr('src');
	    $('#preview').attr('src', src).fadeIn();
	    $('#overlay').fadeIn();
    });

	$('#overlay').on('click', function() {
        $('#preview').fadeOut();
        $('#overlay').fadeOut();
    });

	$(document).on('click', '.viewProduct', function(e) {
		e.preventDefault();
		var produrl = $(this).attr('name');
		swal({
			type:'info',
            position:'top',
            title:'View Product',
            confirmButtonText:'View Product',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'View this product as it will be shown to visitors',
        }).then((result)=>{
            if (result.value) {
                window.open(site.url + produrl, '_blank');
            }
        });
	});

	$(document).on('click', '.editProduct', function(e) {
		e.preventDefault();
		var editurl = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Edit Product',
            confirmButtonText:'Continue',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you want to make changes to this product',
        }).then((result)=>{
            if (result.value) {
				window.open(site.url+editurl, '_blank');
            }
        });
	});

	$(document).on('click', '.publishProduct', function(e) {
		e.preventDefault();
		var prodid = $(this).attr('name');
		var rowid = $(this).attr('rw');
		swal({
			type:'question',
            position:'top',
            title:'Publish Product',
            confirmButtonText:'Publish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm publish product, Visitors can search and find your product',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-product',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'publish',id:prodid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Product Publish Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#product-table').load(location.href + " #product-table>*", "");
                    		swal({type:'success',title:'Product Publish Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.unpublishProduct', function(e) {
		e.preventDefault();
		var prodid = $(this).attr('name');
		var rowid = $(this).attr('rw');
		swal({
			type:'question',
            position:'top',
            title:'Unpublish Product',
            confirmButtonText:'Unpublish',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm unpublish product, Visitors can no longer find your product',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-product',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'unpublish',id:prodid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Product Unpublish Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
                    		$('#product-table').load(location.href + " #product-table>*", "");
                    		swal({type:'success',title:'Product Unpublish Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});

	$(document).on('click', '.deleteProduct', function(e) {
		e.preventDefault();
		var prodid = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Delete Product',
            confirmButtonText:'Delete',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm delete product, this product will no longer be available to you and visitors',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=action-product',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'delete',id:prodid},
		            success: function(response){
		            	if (response.status == 'error') {
                    		swal({type:'error',title:'Product Delete Failed!',html: "<p>"+response.msg+"</p>"});
                    	} else {
							$('#product-table').load(location.href + " #product-table>*", "");
                    		swal({type:'success',title:'Product Delete Successful!',html: "<p>"+response.msg+"</p>"});
                    	}
		            }
		        });
            }
        });
	});


	// $(document).on('change', '#pCat', function(e){
	// 	$("#proInputs > *").slice(2).remove();
	// 	var cat = $(this).find(":selected").val();
	// 	if (cat !== '') {
	// 		var ipts = JSON.parse($(this).find(":selected").attr('ipts'));
	// 		if (ipts.length !== 0) {
	// 			$.each(ipts, function (key, arr) {
	// 				var y = $('<div>').attr({class:"col-12 "});
	// 				var t = $("<div>").attr({class:"ui_kit_input mb25 "});
	// 				var s = $("<div>").attr({class:"ui_kit_select_search mb25 "});
	// 				var h = $("<h5>").attr({class:"short_code_title"}).text(arr.placeholder);
	// 				if (arr.type == 'text' || arr.type == 'number') {
	// 					var x = $("<input>").attr({class:"form-control "});
	// 					$.each(arr, function (name,value) {
	// 						if(name == "col"){
	// 							//y.attr({class:y.attr("class")+value+" "});
	// 							y.addClass(value);
	// 						} else {
	// 							x.attr(name, value);
	// 						}
	// 						if (name == "required") {
	// 							h.append(` <span class="text-thm3">*</span>`);
	// 						}
	// 						if (name == "info") {
	// 							h.append(` [`+value+`]`);
	// 						}
	// 					});
	// 					t.append(h);
	// 					t.append(x);
	// 				}
	// 				if (arr.type == 'select') {
	// 					var x = $('<select>').attr({class:"selectpicker ",'data-width':"100%"});
	// 					//var optionlist = eval(arr["data"]); // convert to js global var name and assign data of global variable to new variable
	// 					var optionlist = window[arr["data"]] || []; // convert to js global var name and assign data of global variable to new variable
	// 					$.each(arr, function (name,value) {
	// 						if(name == "col"){
	// 							//y.attr({class:y.attr("class")+value+" "});
	// 							y.addClass(value);
	// 						}
	// 						if (name == "data-live-search") {
	// 							x.attr({name:value});
	// 						}
	// 						if(name == "multiple"){
	// 							x.attr({"title":arr.placeholder});
	// 							x.attr(name, value);
	// 							x.attr({name:x.attr("name")+"[]"});
	// 						}
	// 						if(name == "placeholder" && arr.multiple === undefined){
	// 							x.append($("<option></option>").val('').text(value));
	// 						}
	// 						if(name != "col" && name != "placeholder" && name != "multiple"){
	// 							x.attr(name, value);
	// 						}
	// 						if (name == "required") {
	// 							h.append(` <span class="text-thm3">*</span>`);
	// 						}
	// 						if (name == "info") {
	// 							h.append(` [`+value+`]`);
	// 						}
	// 					});
	// 					$.each(optionlist, function (name,value) {
	// 						x.append($("<option></option>").text(value));
	// 					});
	// 					s.append(h);
	// 					s.append(x);
	// 				}
	// 				if (arr.type == 'text' || arr.type == 'number') {
	// 					y.append(t);
	// 				}
	// 				if (arr.type == 'select') {
	// 					y.append(s);
	// 				}
	// 				$('#proInputs').append(y);
	// 			});
	// 			$('.selectpicker').selectpicker("render");
	// 		}
	// 	}
	// });
	
	$(document).on('change', '#pCat', function () {
		
		$('#proInputs').children().slice(2).remove();
		
		const selectedOption = $(this).find(':selected');
		const cat = selectedOption.val();
		if (!cat) return;
		
		let iptsAttr = selectedOption.attr('ipts');
		if (!iptsAttr) {
			return;
		}
		
		let ipts;
		try {
			ipts = JSON.parse(iptsAttr);
			
			// Convert object with numeric keys into an array
			ipts = Object.values(ipts);
		} catch (error) {
			return;
		}
		
		if (!Array.isArray(ipts) || ipts.length === 0) {
			return;
		}
		
		ipts.forEach(arr => {
			if (typeof arr !== 'object' || arr === null) {
				return;
			}
			
			const fieldWrapper = $('<div>').addClass(`col-12 ${arr.col || ''}`);
			const label = $('<h5>').addClass('short_code_title').text(arr.placeholder);
			
			if (arr.required) label.append(' <span class="text-thm3">*</span>');
			if (arr.info) label.append(` [${arr.info}]`);
			
			let inputElement;
			if (arr.type === 'text' || arr.type === 'number') {
				inputElement = $('<input>').addClass('form-control').attr(arr);
				fieldWrapper.append($('<div>').addClass('ui_kit_input mb25').append(label, inputElement));
			} else if (arr.type === 'select') {
				inputElement = $('<select>').addClass('selectpicker').attr({
					'data-width': '100%',
					'name': arr.multiple ? `${arr.name}[]` : arr.name,
					'multiple': arr.multiple || false
				});
				
				let optionsData = [];
				if (typeof window[arr.data] !== 'undefined' && Array.isArray(window[arr.data])) {
					optionsData = window[arr.data];
				}
				
				if (!arr.multiple) inputElement.append($('<option>').val('').text(arr.placeholder));
				optionsData.forEach(value => inputElement.append($('<option>').text(value)));
				
				fieldWrapper.append($('<div>').addClass('ui_kit_select_search mb25').append(label, inputElement));
			}
			
			$('#proInputs').append(fieldWrapper);
		});
		
		$('.selectpicker').selectpicker('render');
	});
	

	if ($('#postCat').length) {
		var ipts = JSON.parse($('#postCat').val());
		if (ipts.length !== 0) {
			$.each(ipts, function (key, arr) {
					var y = $('<div>').attr({class:"col-12 "});
					var t = $("<div>").attr({class:"ui_kit_input mb25 "});
					var s = $("<div>").attr({class:"ui_kit_select_search mb25 "});
					var h = $("<h5>").attr({class:"short_code_title"}).text(arr.placeholder);
					if (arr.type == 'text' || arr.type == 'number') {
						var x = $("<input>").attr({class:"form-control "});
						$.each(arr, function (name,value) {
							if(name == "col"){
								//y.attr({class:y.attr("class")+value+" "});
								y.addClass(value);
							} else {
								x.attr(name, value);
							}
							if (name == "required") {
								h.append(` <span class="text-thm3">*</span>`);
							}
							if (name == "info") {
								h.append(` [`+value+`]`);
							}
						});
						t.append(h);
						t.append(x);
					}
					if (arr.type == 'select') {
						var x = $('<select>').attr({class:"selectpicker ",'data-width':"100%"});
						//var optionlist = eval(arr["data"]); // convert to js global var name and assign data of global variable to new variable
						var optionlist = window[arr["data"]] || []; // convert to js global var name and assign data of global variable to new variable
						$.each(arr, function (name,value) {
							if(name == "col"){
								//y.attr({class:y.attr("class")+value+" "});
								y.addClass(value);
							}
							if(name == "multiple"){
								x.attr({"title":arr.placeholder});
								x.attr(name, value);
								x.attr({name:x.attr("name")+"[]"});
							}
							if(name == "placeholder" && arr.multiple === undefined){
								x.append($("<option></option>").val('').text(value));
							}
							if(name != "col" && name != "placeholder" && name != "multiple"){
								x.attr(name, value);
							}
							if (name == "required") {
								h.append(` <span class="text-thm3">*</span>`);
							}
							if (name == "info") {
								h.append(` [`+value+`]`);
							}
						});
						$.each(optionlist, function (name,value) {
							x.append($("<option></option>").text(value));
						});
						s.append(h);
						s.append(x);
					}
					if (arr.type == 'text' || arr.type == 'number') {
						y.append(t);
					}
					if (arr.type == 'select') {
						y.append(s);
					}
					$('#proInputs').append(y);
				});
				$('.selectpicker').selectpicker("render");
		}
	}

	if ($('#postInputs').length) {
		var ipts = JSON.parse($('#postInputs').val());
		$.each(ipts, function (name,value) {
			var ele = $('[name="'+name+'"]');
			if(ele.is('input')){
				ele.val(value);
			} else {
				ele.selectpicker("val",value);
			}
		});
	}

	$(document).on('change', '#pState0', function(e){
		$("#pCity0 > *").slice(1).remove();
		var state = $(this).find(":selected").val();
		if (state !== '') {
			for (i = 0; i < cities[state].length; i++) {
				$("#pCity0").append($("<option></option>").text(cities[state][i]));
			}
			$('#pCity0').selectpicker('destroy');
			$('#pCity0').selectpicker('render');
		}
	});

	$(document).on('change', '#pState1', function(e){
		e.preventDefault();
		$("#pCity1 > *").slice(1).remove();
		var state = $(this).find(":selected").val();
		if (state !== '') {
			for (i = 0; i < cities[state].length; i++) {
				$("#pCity1").append($("<option></option>").text(cities[state][i]));
			}
			$('#pCity1').selectpicker('destroy');
			$('#pCity1').selectpicker('render');
		}
	});

	$(document).on('change', '#pBiz', function(e){
		$("#pShop > *").slice(1).remove();
		var shops = $(this).find(":selected").attr('shops');
		if (shops !== '') {
			shops = JSON.parse(shops);
			$.each(shops, function(index,shop) {
				$("#pShop").append($("<option></option>").val(shop.id).text(shop.name));
			});
			$('#pShop').selectpicker('destroy');
			$('#pShop').selectpicker('render');
		}
	});

	$(document).on('submit', '#newProduct', function(e) {
    	e.preventDefault();
    	if (uploadedFiles.length > 1) {
    		var totalSize = 0;
    		for (var i = 0; i < uploadedFiles.length; i++) {
				totalSize += uploadedFiles[i].size;
			}
			var formdata = new FormData(this);
	        var timeStart = new Date().getTime();
	        swal({ type: 'info',title:'New Product',html: '<hr>Uploading Product Images, please wait...<br><br><div class="progress" style="height:25px;"><div class="progress-bar" style="width:0%;"></div></div>',
	            onBeforeOpen: () => {
	                Swal.showLoading();
	                $.ajax({
	                    type: 'POST', url: site.url+'/asset/php/User.php?action=new-product', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
	                    xhr: function() {
                            var xhr = new window.XMLHttpRequest();
                            xhr.upload.addEventListener("progress", function(evt) {
                                if (evt.lengthComputable) {
                                    var percentComplete = Math.min((evt.loaded / evt.total) * 100, 100).toFixed(2);
                                    $('.progress-bar').css('width', percentComplete + '%');
                                    $('.progress-bar').text(percentComplete + '%');
                                }
                            }, false);
                            return xhr;
                        },
	                    success: function(response){
	                    	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                        if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
		                        	if (response.status == 'error') {
		                        		swal({type:'error',title:'Product Upload Failed!',html: "<p>"+response.msg+"</p>",});
		                        	} else {
		                        		// document.getElementById('newProduct').reset();
		                        		// $('div.previewImage').remove();
		                        		// $('#product-table').load(location.href + " #product-table>*", "");
		                        		swal({
			                                type: 'success',title:'Product Upload Successful!',html: "<p>"+response.msg+"</p>",
			                            });
			                            setTimeout(function(){
			                            	window.location.href = '';
			                            },1500);
		                        	}
		                        }
	                        }, tout);
	                    }
	                });
	            },allowOutsideClick:false
	        });
	    } else {
	    	toastr.error('Please upload at least 2 images to continue','Product Image Upload!');
	    }
	});

	$(document).on('submit', '#editProduct', function(e) {
    	e.preventDefault();
    	if (uploadedFiles.length > 1) {
    		var totalSize = 0;
    		for (var i = 0; i < uploadedFiles.length; i++) {
				totalSize += uploadedFiles[i].size;
			}
			var formdata = new FormData(this);
	        var timeStart = new Date().getTime();
	        swal({ type: 'info',title:'Edit Product',html: '<hr>Updating Product Changes, please wait...<br><br><div class="progress" style="height:25px;"><div class="progress-bar" style="width:0%;"></div></div>',
	            onBeforeOpen: () => {
	                Swal.showLoading();
	                $.ajax({
	                    type: 'POST', url: site.url+'/asset/php/User.php?action=edit-product', data: formdata, cache: false, dataType: 'JSON', contentType: false,processData: false,
	                    xhr: function() {
                            var xhr = new window.XMLHttpRequest();
                            xhr.upload.addEventListener("progress", function(evt) {
                                if (evt.lengthComputable) {
                                    var percentComplete = Math.min((evt.loaded / evt.total) * 100, 100).toFixed(2);
                                    $('.progress-bar').css('width', percentComplete + '%');
                                    $('.progress-bar').text(percentComplete + '%');
                                }
                            }, false);
                            return xhr;
                        },
	                    success: function(response){
	                    	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                        if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
		                        	if (response.status == 'error') {
		                        		swal({type:'error',title:'Product Edit Failed!',html: "<p>"+response.msg+"</p>",});
		                        	} else {
		                        		swal({
			                                type:'success',showConfirmButton:false,title:'Product Changes Saved!',html: "<p>"+response.msg+"</p>",
			                            });
			                            setTimeout(function(){
			                            	window.location.href = '';
			                            },1000);
		                        	}
		                        }
	                        }, tout);
	                    }
	                });
	            },allowOutsideClick:false
	        });
	    } else {
	    	toastr.error('Please upload at least 2 images to continue','Product Image Upload!');
	    }
	});

	$(document).on('click', '#click-photo', function(e){
    	e.preventDefault();
    	$('#profile-photo').click();
    });

    $(document).on('click', '#delete-photo', function(e){
    	e.preventDefault();
    	swal({
	        position:'top',
	        title:'Delete Profile Photo',
	        confirmButtonText:'Confirm',
	        reverseButtons:true,
	        showCancelButton:true,
	        cancelButtonColor:'#ff6666',
	        cancelButtonText:'Cancel',
	        text:'Confirm you want to delete your profile photo.',
	    }).then((result)=>{
	        if (result.value) {
	        	swal({ type: 'info',title:'Profile Photo Delete', onBeforeOpen: () => {
	                Swal.showLoading();
	            	$.ajax({type: 'POST', url: site.url+'/asset/php/User.php?action=delete-photo',data:{csrf_token:$('meta[name="csrf_token"]').attr('content')},cache:false,dataType:'JSON',
	                    success: function(response){
	                    	if (response.status == 'error') {
	                    		swal({type:'error',title:'Profile Picture Delete Failed!',html: "<p>"+response.msg+"</p>",});
	                    	} else {
	                    		$('#photo-div').load(location.href + " #photo-div>*", "");
	                    		$('#photo-nav').load(location.href + " #photo-nav>*", "");
	                    		swal({type:'success',title:'Profile Picture Deleted!',html: "<p>"+response.msg+"</p>",});
	                    	}
	                    }
	                });
	            },allowOutsideClick:false,html: "<hr>Deleting your profile photo, please wait..."});
	        }
	    });
    });

	$(document).on('change', '#profile-photo', async function(e){
        e.preventDefault();
        var pic = $('#profile-photo').prop('files')[0];
        var form_data = new FormData();
        const csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
        var imagefile = pic.type;
        var match= ["image/jpeg","image/png","image/jpg"];
        if(!((imagefile==match[0]) || (imagefile==match[1]) || (imagefile==match[2]))) {
            swal('Image Error','Please select a valid image file','error');
        } else if((pic.size/1000000) > 5.1){
            swal('Image Error','Image size is more than 5MB','error');
        } else {
        	const compressedFile = await compressImage(this.files[0], { quality: 0.9, type: 'image/jpeg', w:400, h:400});
        	form_data.append('photo',compressedFile);
        	form_data.append('csrf_token',csrfMetaTag.getAttribute('content'));
            var reader = new FileReader();
            reader.onload = function(e) {
                data = '<br><img src="'+reader.result+'" width="100%"><br><br>';
                swal({
                    position:'top',
                    title:'Confirm Profile Photo',
                    confirmButtonText:'Confirm',
                    reverseButtons:true,
                    showCancelButton:true,
                    cancelButtonColor:'#ff6666',
                    cancelButtonText:'Cancel',
                    html: data,
                }).then((result)=>{
                	$('#profile-photo').val('');
                    if (result.value) {
                    	swal({ type: 'info',title:'Profile Photo Upload',allowOutsideClick:false,
                    		html: '<hr>Uploading your profile photo, please wait...<br><br><div class="progress" style="height:25px;"><div class="progress-bar" style="width:0%;"></div></div>',
                    		onBeforeOpen: () => {
				                Swal.showLoading();
		                    	$.ajax({
				                    type: 'POST', url: site.url+'/asset/php/User.php?action=profile-image',data:form_data,cache:false,dataType:'JSON',contentType:false,processData:false,
				                    xhr: function() {
	                                    var xhr = new window.XMLHttpRequest();
	                                    xhr.upload.addEventListener("progress", function(evt) {
	                                        if (evt.lengthComputable) {
	                                            var percentComplete = Math.min((evt.loaded / evt.total) * 100, 100).toFixed(2);
	                                            $('.progress-bar').css('width', percentComplete + '%');
	                                            $('.progress-bar').text(percentComplete + '%');
	                                        }
	                                    }, false);
	                                    return xhr;
	                                },
				                    success: function(response){
			                        	if (response.status == 'error') {
			                        		swal({type:'error',title:'Profile Picture Failed!',html: "<p>"+response.msg+"</p>",});
			                        	} else {
			                        		$('#photo-div').load(location.href + " #photo-div>*", "");
			                        		$('#photo-nav').load(location.href + " #photo-nav>*", "");
			                        		swal({type:'success',title:'Profile Picture Updated!',html: "<p>"+response.msg+"</p>",});
			                        	}
				                    }
				                });
			                }
		            	});
                    }
                });
            }
         	reader.readAsDataURL(compressedFile); // somehow throws error if i move this from here
        }
    });

    $(document).on('submit', '#profileInfo', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Change Account Information',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({ url: site.url+'/asset/php/User.php?action=account-info',type:'POST',cache:false,dataType:'JSON',data:formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                        	if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
			                    	if (response.status == 'error') {
		                        		swal({type:'error',title:'Profile Changes Failed!',html: "<p>"+response.msg+"</p>"});
		                        	} else {
		                        		swal({type:'success',title:'Profile Changes Successful!',html: "<p>"+response.msg+"</p>"});
		                        	}
		                        }
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Saving your profile information, please wait..."
        });
	});

	$(document).on('submit', '#socialForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Update Social Handles',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({ url: site.url+'/asset/php/User.php?action=social-handle',type:'POST',cache:false,dataType:'JSON',data:formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                        	if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
			                    	if (response.status == 'error') {
		                        		swal({type:'error',title:'Social Handle Changes Failed!',html: "<p>"+response.msg+"</p>"});
		                        	} else {
		                        		swal({type:'success',title:'Social Handle Changes Successful!',html: "<p>"+response.msg+"</p>"});
		                        	}
		                        }
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Updating your social handles, please wait..."
        });
	});

	$(document).on('submit', '#changePasswordForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Change Account Password',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({ url: site.url+'/asset/php/User.php?action=change-password',type:'POST',cache:false,dataType:'JSON',data:formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                        	if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
			                    	if (response.status == 'error') {
		                        		swal({type:'error',title:'Password Change Failed!',html: "<p>"+response.msg+"</p>"});
		                        	} else {
		                        		document.getElementById('changePasswordForm').reset();
		                        		swal({type:'success',title:'Password Change Successful!',html: "<p>"+response.msg+"</p>"});
		                        	}
		                        }
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Validating account password, please wait..."
        });
	});

	$(document).on('submit', '#passwordResetForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Reset Account Password',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({ url: site.url+'/asset/php/Auth.php?action=reset-password',type:'POST',cache:false,dataType:'JSON',data:formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                        	if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
			                    	if (response.status == 'error') {
		                        		swal({type:'error',title:'Password Reset Failed!',html: "<p>"+response.msg+"</p>"});
		                        	} else {
		                        		document.getElementById('passwordResetForm').reset();
		                        		swal({type:'success',title:'Password Reset Successful!',html: "<p>"+response.msg+"</p>"});
		                        		setTimeout(function() {
											window.location.href = site.url+'/log-in';
										}, 1000);
		                        	}
		                        }
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Validating account password, please wait..."
        });
	});

	$(document).on('submit', '#userPrefForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Update Preference',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({ url: site.url+'/asset/php/User.php?action=user-pref',type:'POST',cache:false,dataType:'JSON',data:formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                        	Swal.close();
                        	if ('error' in response) {
		                            $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
		                        } else {
			                    	$.each(response.success, function(index, msg) { toastr.success(msg,'Successful'); });
		                        }
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Updating account preference, please wait..."
        });
	});

	$(document).on('submit', '#closeAccount', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'warning',title:'Close Account',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({ url: site.url+'/asset/php/User.php?action=close-account',type:'POST',cache:false,dataType:'JSON',data:formdata,
                    success: function(response){
                    	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                        setTimeout(function() {
                        	if ('error' in response) {
		                            Swal.close();
		                            $.each(response.error, function(index, msg) {
		                                toastr.error(msg,'Error Notice!');
		                            });
		                        } else {
			                    	if (response.status == 'error') {
		                        		swal({type:'error',title:'Account Termination Failed!',html: "<p>"+response.msg+"</p>"});
		                        	} else {
		                        		swal({type:'success',title:'Account Termination Successful!',html: "<p>"+response.msg+"</p>"});
		                        	}
		                        }
						}, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Closing your account, please wait..."
        });
	});

	if ($('#ticket-table').length) {
		setTimeout(function(){ $('#ticket-table').load(location.href + " #ticket-table>*", ""); },10000);
	}

	$(document).on('submit', '#ticketForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'New Support Ticket', onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({ url: site.url+'/asset/php/User.php?action=new-ticket',type:'POST',cache:false,dataType:'JSON',data:formdata,
                success: function(response){
                	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function() {
                    	if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
	                        } else {
		                    	if (response.status == 'error') {
	                        		swal({type:'error',title:'Create Ticket Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		$('body').removeClass('newbiz-hidden-sidebar-content');
	                        		$('#ticket-table').load(location.href + " #ticket-table>*", "");
	                        		document.getElementById('ticketForm').reset();
	                        		swal({type:'success',title:'Create Ticket Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
					}, tout);
                }
            });
        },allowOutsideClick:false,html: "<hr>Creating support ticket, please wait..."
        });
	});

	$(document).on('click', '.submit-ticket', function(e) {
		e.preventDefault();
		var id = $(this).attr('id');
		var msg = $("input[name='"+id+"']").val();
		var img = $(this).attr('img');
		var dt = new Date();
        $.ajax({
            url: site.url+'/asset/php/User.php?action=ticket-message',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),msg:msg,id:id},
            success: function(response){
            	if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
          			$('.chatting_content').append(
          			`<li class="reply first">
		              <div class="df justify-content-end">
		                <h5 class="title"><small class="body-color mr15">`+dt.toDateString()+` - `+dt.toLocaleTimeString()+`</small> You</h5>
		                <img width="50px" height="50px" class="img-fluid align-self-end ms-3" src="`+site.url+`/asset/img/user/`+img+`" alt="mm3.jpg"/>
		              </div>
		              <p>`+msg+`</p>
		            </li>`);
		            $("input[name='"+id+"']").val('');
		            $('.inbox_chatting_box').scrollTop($('.inbox_chatting_box')[0].scrollHeight - $('.inbox_chatting_box')[0].clientHeight);
            	}
            }
        });
	});

	function composeChat(chat_arr,id,img){
		return new Promise((resolve) => {
			var chat = `
			<div class="openticket-hidden-sbar" style="z-index:101!important;">
				<div class="hsidebar-header">
				  <div class="sidebar-close-icon" onclick="$('body').removeClass('openticket-hidden-sidebar-content');"><span class="flaticon-close"></span></div>
				  <h4 class="title">Ticket ID: `+id+`</h4>
				</div>
				<div class="hsidebar-content">
				  <div class="message_container mt30-md">
				    <div class="user_heading">
				      <div class="wrap">
				        <span class="contact-status online"></span>
				        <img width="50px" height="50px" class="img-fluid mr10" src="`+site.url+`/asset/img/avatar.webp">
				        <div class="meta">
				          <a class="text-thm3 tdu float-end fz14 closeTicket" name="`+id+`" href="#">Close Ticket</a>
				          <h5 class="name">Mubbi Support</h5>
				          <p class="preview">Admin</p>
				        </div>
				      </div>
				    </div>
				    <div class="inbox_chatting_box">
				    	<ul class="chatting_content">`;
			$.each(JSON.parse(chat_arr.message), function(index,msg) {
				var dt = new Date(+(index)*1000);
				if (msg.from == 'user') {
					chat += `
					<li class="reply first">
		              <div class="df justify-content-end">
		                <h5 class="title"><small class="body-color mr15">`+dt.toDateString()+` - `+dt.toLocaleTimeString()+`</small> You</h5>
		                <img onerror="this.onerror=null; this.src='`+site.url+`/asset/img/avatar.webp';" width="50px" height="50px" class="img-fluid align-self-end ms-3" src="`+site.url+`/asset/img/user/`+img+`" alt="mm3.jpg"/>
		              </div>
		              <p>`+msg.message+`</p>
		            </li>
					`;
				}
				if (msg.from == 'admin') {
					chat += `
		            <li class="sent">
		              <div class="df">
		                <img onerror="this.onerror=null; this.src='`+site.url+`/asset/img/avatar.webp';" width="50px" height="50px" class="img-fluid align-self-start me-3" src="`+site.url+`/asset/img/avatar.webp" alt="mm2.jpg"/>
		                <h5 class="title">Mubbi Support <small class="body-color ml15">`+dt.toDateString()+` - `+dt.toLocaleTimeString()+`</small></h5>
		              </div>
		              <p>`+msg.message+`</p>
		            </li>
					`;
				}
			});
			chat += `
						</ul>
			        </div>
			        <div class="message_input">
			          <form onsubmit="return false;" class="row-cols-lg-auto g-3 align-items-center">
			            <input class="form-control" name="`+id+`" placeholder="Type a Message" style="padding-right:100px;">
			            <button id="`+id+`" img="`+img+`" class="btn submit-ticket" type="button" style="top:25px;">Send</button>
			          </form>
			        </div>
			      </div>
			   </div>
			</div>`;
			resolve(chat);
		});
	}

	$(document).on('click', '.openTicket', async function(e) {
		e.preventDefault();
		var id = $(this).attr('name');
		var img = $(this).attr('img');
    	swal({ type: 'info',title:'Support Ticket', onBeforeOpen: async () => {
            Swal.showLoading();
            $.ajax({
	            url: site.url+'/asset/php/User.php?action=get-ticket',type:'POST',cache: false,dataType:'JSON',
	            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
	            success: async function(response) {
	            	if ('error' in response) {
	                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
	                } else {
	                	// do an await before closing swal
	                	var chat = await composeChat(response.success,id,img);
	                	if (chat) {
		                	Swal.close();
		          			$('#ticket-table').load(location.href + " #ticket-table>*", "");
		          			$('#ticket-open').html(chat);
						    setTimeout(function(){ $('body').addClass('openticket-hidden-sidebar-content'); },400);
						}
	            	}
	            }
	        });
	    },allowOutsideClick:false,html: "<hr>Retrieving ticket messages, please wait..."
        });
	});

	$(document).on('click', '.closeTicket', function(e) {
		e.preventDefault();
		var id = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Close Support Ticket',
            confirmButtonText:'Close Ticket',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm issues resolved by closing this support ticket',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Close Support Ticket', onBeforeOpen: () => {
		            Swal.showLoading();
	                $.ajax({
			            url: site.url+'/asset/php/User.php?action=close-ticket',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
			            success: function(response) {
			            	if ('error' in response) {
			                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
			                } else {
			                	$('body').removeClass('openticket-hidden-sidebar-content');
			                	if ($('.openticket-hidden-sbar').length) {
			                		$('body').removeClass('openticket-hidden-sidebar-content');
			                	}
			          			$('#ticket-table').load(location.href + " #ticket-table>*", "");
			          			swal({type:'success',title:'Ticket Closed!',html: "<p>"+response.success+"</p>"});
			            	}
			            }
			        });
			    },allowOutsideClick:false,html: "<hr>Closing support ticket, please wait..."
		        });
	        }
        });
	});

	$(document).on('submit', '#newAddressForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Update Address Book', onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({ url: site.url+'/asset/php/User.php?action=new-address',type:'POST',cache:false,dataType:'JSON',data:formdata,
                success: function(response){
                	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function() {
                    	if ('error' in response) {
                    		Swal.close();
                            $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!');});
                        } else {
                        	document.getElementById('newAddressForm').reset();
                        	$('#address-list').load(location.href + " #address-list>*", "");
                        	// Close the modal
                        	$('#newAddressModal').modal('hide');
                        	swal({type:'success',title:'New Address Added!',html: "<p>"+response.msg+"</p>"});
                        }
					}, tout);
                }
            });
            },allowOutsideClick:false,html: "<hr>Adding new address, please wait..."
        });
	});

	$(document).on('click', '.edit-address', function(e) {
		e.preventDefault();
		var editurl = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Edit Address',
            confirmButtonText:'Continue',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you want to make changes to this address',
        }).then((result)=>{
            if (result.value) {
                window.location.href = site.url+editurl;
            }
        });
	});

	$(document).on('submit', '#editAddressForm', function(e) {
    	e.preventDefault();
        formdata = $(this).serialize();
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Edit Address Details',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type:'POST',url:site.url+'/asset/php/User.php?action=edit-address',data:formdata,cache:false,dataType:'JSON',
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type:'error',title:'Address Changes Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		swal({type:'success',title:'Address Changes Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Saving address changes, please wait..."
        });
	});

	$(document).on('click', '.delete-address', function(e) {
		e.preventDefault();
		var id = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Confirm Delete Address',
            confirmButtonText:'Delete Address',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you want to delete this address',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=delete-address',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
		            success: function(response) {
		            	if ('error' in response) {
		                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
		                } else {
		          			$('#address-list').load(location.href + " #address-list>*", "");
		          			$.each(response.success, function(index, msg) { toastr.success(msg,'Successful'); });
		            	}
		            }
		        });
	        }
        });
	});

    $('.drop-text').on('click', function(e) {
		e.preventDefault();
		$('#fileInput').click();
	});

	$('#inputBTN').on('click', function(e) {
		e.preventDefault();
		$('#fileInput').click();
	});

	// Drag over event
	$('#dropArea').on('dragover', function(e) {
		e.preventDefault();
		$(this).addClass('drag-over');
	});

	// Drag leave event
	$('#dropArea').on('dragleave', function(e) {
		e.preventDefault();
		$(this).removeClass('drag-over');
	});

	// Drop event
	$('#dropArea').on('drop', function(e) {
		e.preventDefault();
		$(this).removeClass('drag-over');
		var files = e.originalEvent.dataTransfer.files;
		handleFileDrop(files);
	});

	// File input change event
	$('#fileInput').on('change', function(e) {
		var files = e.target.files;
		handleFileDrop(files);
	});

	var uploadedFiles = '';

	function fetchImageAsFile(url) {
		const filename = url.split('/').pop();
		return fetch(url)
		.then(response => response.blob())
		.then(blob => new File([blob], filename.slice(13),{ type: "image/jpeg" }));
	}

	if ($('#dropArea').attr('data') !== undefined) {
		var imgs = JSON.parse($('#dropArea').attr('data'));
		const input = document.getElementById('fileInput');
		const fileList = new DataTransfer();

		// Create an array to hold all the promises
		const promises = imgs.map(url => fetchImageAsFile(site.url+'/asset/img/product/'+url));

		// Use Promise.all() to wait for all promises to resolve
		Promise.all(promises).then(files => {
			// Add each file to the fileList
			files.forEach(file => fileList.items.add(file));

			// Set the files property of the input element
			input.files = fileList.files;
			handleFileDrop(fileList.files);
		});
	}

	  // Function to handle file drop
	  async function handleFileDrop(files) {
	  	const dt = new DataTransfer();
	  	var count = 0;
	  	// add old files
	  	if (uploadedFiles !== '') {
	    	for (var i = 0; i < uploadedFiles.length; i++) {
	    		count += 1;
	        const oldfile = uploadedFiles[i];
	        dt.items.add(oldfile);
	      }
	    }
	    // append new files
	    if (files) {
	    	// Use dynamic max images limit (default to 10 if not set)
	    	var maxImages = typeof MAX_PRODUCT_IMAGES !== 'undefined' ? MAX_PRODUCT_IMAGES : 10;
	    	
	    	// Calculate how many new images we can add
	    	var availableSlots = maxImages - count;
	    	if (availableSlots <= 0) {
	    		toastr.warning('You have reached the maximum number of images (' + maxImages + ') allowed on your plan','Image Limit Reached');
	    		const input = document.getElementById('fileInput');
	    		uploadedFiles = dt.files;
	    		input.files = dt.files;
	    		return;
	    	}
	    	
	    	// Limit files to available slots
	    	var filesToProcess = files.length > availableSlots ? Array.from(files).slice(0, availableSlots) : Array.from(files);
	    	
	    	// Show warning if some files were removed
	    	if (files.length > availableSlots) {
	    		toastr.info('Only the first ' + availableSlots + ' image(s) were selected. Your plan allows up to ' + maxImages + ' images per product.','Images Limited');
	    	}
	    	
	    	// Process each file
	    	for (var i = 0; i < filesToProcess.length; i++) {
		        const file = filesToProcess[i];
		        var match= ["image/jpeg","image/png","image/jpg"];
		        if (file.type==match[0] || file.type==match[1] || file.type==match[2]) {
		        	if (file.size > 0 && file.size < 5242880) {
				        if (!checkIfFileExists(file)) {
							const compressedFile = await compressImage(file, {quality:0.9,type:'image/jpeg',w:600,h:600});
							dt.items.add(compressedFile);		            
							var reader = new FileReader();
							reader.onload = function(e) {
								const imgContainer = $('<div class="previewImage"></div>');
								const img = $('<img src="' + e.target.result + '">');
								const deleteBtn = $('<button class="btn btn-outline-danger btn-sm deleteButton">Delete</button>');
					            deleteBtn.click(function() {
					            	const st = deleteImage(file.name);
					            	if (st === true) {
					            		index = $(this).parent('.previewImage').index();
										$(this).parent('.previewImage').remove();
					            	}
					            });
					            imgContainer.append(img);
					            imgContainer.append(deleteBtn);
					            $('#imagePreview').append(imgContainer);
				        	}
				        	reader.readAsDataURL(compressedFile);
				        } else {
				        	toastr.error('Image already selected','Duplicate File!');
				        }
			        } else {
			        	toastr.error('Please select an image file less than 5MB','File Size Large!');
			        }
		        } else {
		        	toastr.error('Please select [jpeg], [jpg] or [png] image file','File Type Mismatch!');
		        }
	    	} // end of for loop
	    }
	    const input = document.getElementById('fileInput');
	    uploadedFiles = dt.files;
		input.files = dt.files;
	  }

	function checkIfFileExists(file) {
		if (uploadedFiles === '') {return false;}
		for (var i = 0; i < uploadedFiles.length; i++) {
			if (uploadedFiles[i].name === file.name) {
				return true;
			}
		}
		return false;
	}

	function deleteImage(filename){
		const dt = new DataTransfer();
		const input = document.getElementById('fileInput');
		for (let i = 0; i < uploadedFiles.length; i++) {
			const file = uploadedFiles[i];
			if (filename !== file.name){
				dt.items.add(file); // here you exclude the file. thus removing it.
			}
		}
		uploadedFiles = dt.files;
		input.files = dt.files; // Assign the updates list
		return true;
	}

	function justCompressImage(file, options) {
    	return new Promise(function(resolve, reject) {
	        const quality = options.quality || 0.9;
	        const type = options.type || file.type;
	        createImageBitmap(file).then(function(imageBitmap) {
	            const canvas = document.createElement('canvas');
				var width = imageBitmap.width;
				var height = imageBitmap.height;

	            canvas.width = width;
	            canvas.height = height;
	            const ctx = canvas.getContext('2d');
	            ctx.fillRect(0, 0, width, height);
	            ctx.drawImage(imageBitmap,0,0,width,height);

	            canvas.toBlob(function(blob) {
	                resolve(new File([blob], file.name, {type:type}));
	            }, type, quality);
	        });
	    });
	}

    function compressImage(file, options) {
    	return new Promise(function(resolve, reject) {
	        const quality = options.quality || 0.9;
	        const type = options.type || file.type;

	        createImageBitmap(file).then(function(imageBitmap) {
	            const canvas = document.createElement('canvas');

	            var imaxWidth = options.w; // Define the maximum width of the image
				var imaxHeight = options.h; // Define the maximum height of the image

				// Calculate the new dimensions, maintaining the aspect ratio
				let scale = Math.min(imaxWidth / imageBitmap.width, imaxHeight / imageBitmap.height);
				let width = imageBitmap.width * scale;
				let height = imageBitmap.height * scale;
				let x = imaxWidth / 2 - width / 2;
				let y = imaxHeight / 2 - height / 2;

	            canvas.width = imaxWidth;
	            canvas.height = imaxHeight;

	            const ctx = canvas.getContext('2d');
	            ctx.fillStyle = "white";
	            ctx.fillRect(0, 0, imaxWidth, imaxHeight);
	            ctx.drawImage(imageBitmap, x, y,width,height);

	            canvas.toBlob(function(blob) {
	                resolve(new File([blob], file.name, {type:type}));
	            }, type, quality);
	        });
	    });
	}

	function cartItem(pid,shop,qty=1,colr,siz){
		var arr = [];
		var obj = {pid,shop,colr,qty,siz};
		arr.push(obj);
		$.ajax({
            url: site.url+'/asset/php/Auth.php?action=cart-data',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'cart',products:JSON.stringify(arr)},
            success: function(response){
            	$('.span-cart').text(parseInt($('.span-cart').text(), 10) + parseInt(qty, 10));
            	$('.mini_cart').load(location.href + " .mini_cart>*", "");
            	swal({
                    type: 'success',
                    title:'Product Added To Cart',
                    confirmButtonText:'My Cart',
                    // reverseButtons:true,
                    showCancelButton:true,
                    // cancelButtonColor:'#ff6666',
                    cancelButtonText:'Continue Shopping',
                    text: 'Click My Cart to complete your Order or Continue Shopping',
                }).then((result)=>{
                    if (result.value) {
                        window.location.href = site.url+'/cart';
                    }
                });
            }
        });
	}

	$(document).on('click', '.cartIt', function(e) {
		e.preventDefault();
		if (!$('input[id="session"]').length) {
			swal({
                type: 'info',
                title:'Cart Items',
                confirmButtonText:'Login Now',
                showCancelButton:true,
                cancelButtonColor:'#ff6666',
                cancelButtonText:'Dismiss',
                html: '<hr>Hi there, you need to be logged in to access your cart.<hr>'
            }).then((result)=>{
                if (result.value) {
                	$('.signin-filter-btn').click();
                }
            });
			return;
		}
		var pid = $('#guestProId').val();
		var shop = $('#guestShopId').val();
		var qty = $(this).closest("ul").find(".guestQty").val();
		var colr = $('input[name="icolor"]:checked').val();
		var siz = $('.isize.active').attr('title');
		if (qty === undefined) {
			qty = 1;
		}
		if (colr === undefined) {
			colr = '';
		}
		if (siz === undefined) {
			siz = '';
		}
		cartItem(pid,shop,qty,colr,siz);
	});

	$(document).on('click', '.saveIt', function(e) {
		e.preventDefault();
		var arr = [];
		var pid = $('#guestProId').val();
		var shop = $('#guestShopId').val();
		arr.push({pid,shop});
		$.ajax({
            url: site.url+'/asset/php/Auth.php?action=cart-data',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'wishlist',wishes:JSON.stringify(arr)},
            success: function(response){
            	$('.span-wish').text(parseInt($('.span-wish').text(), 10) + 1);
            	toastr.success('This Product has been saved to your wishlist','Wislist Updated!');
            }
        });
	});

	if ($('.thumb_info').length) {
		$(".thumb_info").each(function() {
	        var $this = $(this); // Cache the current block
	        var $input = $this.find(".input-id");
	        var $wish = $this.find(".wish-btn");
	        var $cart = $this.find(".cart-btn");

	        $wish.click(function() {
	        	if (!$('input[id="session"]').length) {
					swal({type: 'info',title:'Cart Items',confirmButtonText:'Login Now',showCancelButton:true,cancelButtonColor:'#ff6666',
						cancelButtonText:'Dismiss',html: '<hr>Hi there, you need to be logged in to access your cart.<hr>'
		            }).then((result)=>{
		                if (result.value) { window.location.href = site.url+'/log-in'; }
		            });
					return;
				}
	            var arr = [];
	            var pid = $input.attr('pid');
	            var shop = $input.attr('sid');
	            var obj = {pid,shop};
				arr.push(obj);
				$.ajax({
		            url: site.url+'/asset/php/Auth.php?action=cart-data',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'wishlist',wishes:JSON.stringify(arr)},
		            success: function(response){
		            	$('.span-wish').text(parseInt($('.span-wish').text(), 10) + 1);
		            	toastr.success('This Product has been saved to your wishlist','Wislist Updated!');
		            }
		        });
	        });

	        $cart.click(function() {
	        	if (!$('input[id="session"]').length) {
					swal({type: 'info',title:'Cart Items',confirmButtonText:'Login Now',showCancelButton:true,cancelButtonColor:'#ff6666',
						cancelButtonText:'Dismiss',html: '<hr>Hi there, you need to be logged in to access your cart.<hr>'
		            }).then((result)=>{
		                if (result.value) { window.location.href = site.url+'/log-in'; }
		            });
					return;
				}
	            var arr = [];
				var pid = $input.attr('pid');
				var shop = $input.attr('sid');
				var qty = 1;
				var colr = '';
				var siz = '';
				cartItem(pid,shop,qty,colr,siz);
	        });
	    });
	}

	$(document).on('change', '.item-shop-change', function(e) {
		e.preventDefault();
		// use cache for this
		var price = $(this).find(":selected").attr('price');
		var eta = $(this).find(":selected").attr('eta');
		var shipsto = JSON.parse($(this).find(":selected").attr('locs'));
		$('#guestShopId').val($(this).val());
		// $('#item-eta').text(eta);
		// $('#item-ship-price').text(price);
		$(".destination-change > *").slice(2).remove();
		for (i = 0; i < shipsto.length; i++) {
			$(".destination-change").append($("<option></option>").text(shipsto[i]));
		}
		
	});

	$(document).on('change', '.destination-change', function(e) {
		e.preventDefault();
		
	});

	$(document).on('change', '#switch-address-div', function(e) {
		e.preventDefault();
		if ($(this).is(":checked")) {
			// show div
			$('#address-div').slideDown(500);
			return;
		}
		// hide div
		$('#address-div').slideUp(500);
	});

	if ($('.each-cart-item').length) {
		$(".each-cart-item").each(function() {
	        var $this = $(this); // Cache the current block
	        var $select = $('.set-ship-fee');
	        var $input = $this.find(".input-shop-id");
	        var $span = $this.find(".shipfee");

	        $select.change(function() {
	        	var state = $(this).find(":selected").attr('state');
	        });
	    });
	}

	const checkEntryExists = (obj, entry) => {
	    const missingKeys = [];  // Array to hold keys where the entry is missing

	    for (const key in obj) {
	        if (!obj[key].includes(entry)) {
	            missingKeys.push(key);  // Add the key to missingKeys if entry is missing
	        }
	    }

	    return missingKeys.length > 0 ? missingKeys : null;
	};

	$(document).on('change', 'select.set-loc', function(e) {
		e.preventDefault();
		var user_loc = '';
		if ($('#switch-address-div').is(':checked')) {
			user_loc = $('select[name="state"]').find(":selected").attr('state');
		} else {
			user_loc = $('select[name="shipto"]').find(":selected").attr('state');
		}
		if ($('#ship-check').length) {
			var locs = JSON.parse($('#ship-check').attr('value'));
			const missingKeys = checkEntryExists(locs, user_loc);

			if (missingKeys) {
			    $('#showLocError').children('div').eq(0).html(`<p class="text-thm3 fz16"><b>${missingKeys.join(', ')}</b> does not ship to your location. Please remove the item from your cart or message the seller.</p>`);
			    $('#showLocError').show();
			    $('#place-order').hide();
			} else {
			    $('#place-order').show();
			    $('#showLocError').hide();
			}
		}
	});

	$(document).on('input change', '.cart-quantity', function(e) {
		e.preventDefault();
		var price_input = $(this).attr('price');
		var cnt = $(this).attr('counter');
		$('.hinput'+cnt).attr('qty',$(this).val());
		$('.'+price_input).text(naira($(this).val()*$(this).attr('amt')));
		$('.'+price_input).attr('val',$(this).val()*$(this).attr('amt'));
		var tot = 0;
		$("td[val]").each(function(){
			tot += parseInt($(this).attr('val'));
		});
		$('#cartSubTotal').text(naira(tot));
		$('#cartTotal').text(naira(tot));
	});

	function deleteCartItem(id,qty,colr,siz){
		$.ajax({
            url: site.url+'/asset/php/Auth.php?action=delete-cart-data',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'cart',id:id,qty:qty,color:colr,siz:siz},
            success: function(response){
            	$('.mini_cart').load(location.href + " .mini_cart>*", "");
            	// if ($('.shopping_cart_area') !== undefined) {
            	// 	$('.shopping_cart_area').load(location.href + " .shopping_cart_area>*", "");
            	// }
            	$('.span-cart').text(parseInt($('.span-cart').text(), 10) - parseInt(qty, 10));
            	toastr.success('Item has been removed from your cart','Cart Updated!');
            }
        });
	}

	$(document).on('click', '.delete-cart-item', function(e) {
		e.preventDefault();
		const id = $(this).attr('name');
		const qty = $(this).attr('qty');
		const colr = $(this).attr('colr');
		const siz = $(this).attr('siz');
		const rwid = $(this).attr('delid');
		swal({
            type: 'question',
            title:'Remove Item From Cart',
            confirmButtonText:'Remove Item',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you want to remove this item from your cart',
        }).then((result)=>{
            if (result.value) {
            	$('#'+rwid).remove();
                deleteCartItem(id,qty,colr,siz);
            }
        });
	});

	function updateCart(arr){
		return new Promise((resolve, reject) => {
			$.ajax({
	            url: site.url+'/asset/php/Auth.php?action=cart-data',type:'POST',cache: false,dataType:'JSON',
	            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),type:'cart',todo:'update',products:JSON.stringify(arr)},
	            success: function(response){
	            	resolve(true);
	            }
	        });
		});
	}

	$(document).on('click', '#updateCart', async function(e) {
		e.preventDefault();
		var arr = [];
		var timeStart = new Date().getTime();
		var tot = 0;
        swal({ type: 'info',title:'Updating Cart',
            onBeforeOpen: async () => {
                Swal.showLoading();
				$("input[name='cart-update-input']").each(function(){
					const pid = $(this).attr('id');
					const shop = $(this).attr('sid');
					const colr = $(this).attr('colr');
					const qty = $(this).attr('qty');
					const siz = $(this).attr('siz');
					var obj = {pid,shop,colr,qty,siz};
					arr.push(obj);
					tot += parseInt(qty, 10);
				});
				var ret = await updateCart(arr);
				if (ret === true) {
					$('.span-cart').text(tot);
	            	$('.mini_cart').load(location.href + " .mini_cart>*", "");
					var timeEnd = new Date().getTime();
	                var timeDiff = timeEnd - timeStart;
	                var tout = 0;
	                if(timeDiff < 1000){tout=1000-timeDiff;}
	                setTimeout(function() {
						Swal.close();
						toastr.success('Cart updated successfully','Cart Updated!');
					}, tout);
				}
            },allowOutsideClick:false,html: "<hr>Updating your Cart, please wait..."
        });
	});

	$(document).on('click', '#gotoCheckout', function(e) {
		e.preventDefault();
		var arr = [];
		var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Processing Cart',
            onBeforeOpen: async () => {
                Swal.showLoading();
				$("input[name='cart-update-input']").each(function(){
					const pid = $(this).attr('id');
					const shop = $(this).attr('sid');
					const colr = $(this).attr('colr');
					const qty = $(this).attr('qty');
					const siz = $(this).attr('siz');
					var obj = {pid,shop,colr,qty,siz};
					arr.push(obj);
				});
				var ret = await updateCart(arr);
				if (ret === true) {
					var timeEnd = new Date().getTime();
	                var timeDiff = timeEnd - timeStart;
	                var tout = 0;
	                if(timeDiff < 1000){tout=1000-timeDiff;}
	                setTimeout(function() {
						Swal.close();
						window.location.href = site.url+'/check-out';
					}, tout);
				}
            },allowOutsideClick:false,html: "<hr>Processing your Cart, please wait..."
        });
	});

	$(document).on('click','#apply-cupon', function(e){
		e.preventDefault();
		var cupon = $('#cupon-code').val();
		swal({
            type: 'info',
            title:'Coupon Code Invalid',
            text: 'Sorry, the coupon code you entered ['+cupon+'] is invalid'
        });
	});

	$(document).on('click','.show-pass', function(e){
		var x = $(".pass").attr('type');
		if (x === "password") {
			$('.pass').attr('type','text');
		} else {
			$('.pass').attr('type','password');
		}
	});

	$(document).on('click', '#resetPass', function(e) {
    	e.preventDefault();
    	var err = false;
    	var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    	var csrf = csrfMetaTag.getAttribute('content');
    	(async () => {
			const {value:formValues} = await swal({
				type: 'question',
				title: 'Reset Password',
				confirmButtonText:'Reset',
                reverseButtons:true,
                showCancelButton:true,
                cancelButtonColor:'#ff6666',
                cancelButtonText:'Cancel',
                allowOutsideClick:false,
                html:`<label>Enter your account email below.</label><input id="swal-input1" placeholder="username@domain.com" class="swal2-input" type="email">`,
                focusConfirm:false,
				preConfirm: () => {
				    if ($('#swal-input1').val() == '' || $('#swal-input1').val().length < 3) {
				    	toastr.error('Enter a valid email address','Error Notice!');
				    	err = true;
				    }
				}
			})
			if (formValues && err === false) {
				var timeStart = new Date().getTime();
				var email = $('#swal-input1').val();
				swal({ type: 'info',title:'Password Reset',html:'<p>Generating password reset link, please wait...</p>',onBeforeOpen: () => { Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/Auth.php?action=reset-pass", data: {email:email,csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg})
				                }
				                if (response.status == "success") {
				                	swal({type:'success',title:'Password Reset Link Sent!',html: "<p>"+response.msg+"</p>",});
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
			}
		})()
    });

    $(document).on('submit', '#newPayment', function(e) {
    	e.preventDefault();
        formdata = $(this).serialize();
        var timeStart = new Date().getTime();
        swal({type:'info',title:'New Payment Method', onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({
                type:'POST',url:site.url+'/asset/php/User.php?action=new-payment',data:formdata,cache:false,dataType:'JSON',
                success: function(response){
                	var timeEnd = new Date().getTime();
                    var timeDiff = timeEnd - timeStart;
                    var tout = 0;
                    if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function() {
                    	if ('error' in response) {
                            Swal.close();
                            $.each(response.error, function(index, msg) {
                                toastr.error(msg,'Error Notice!');
                            });
                        } else {
	                    	if (response.status == 'error') {
	                    		swal({type:'error',title:'Create Payment Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		document.getElementById('newPayment').reset();
	                    		swal({type:'success',title:'Payment Method Successful!',html: "<p>"+response.msg+"</p>"});
	                    		setTimeout(function() {
									window.location.href = '';
	                        	}, 2000);
	                    	}
	                    }
                    }, tout);
                }
            });
            },allowOutsideClick:false,html: "<hr>Creating your payment method, please wait..."
        });
	});

	$(document).on('submit', '#onlinePaymentForm', function(e) {
    	e.preventDefault();
        formdata = $(this).serialize();
        var timeStart = new Date().getTime();
		swal({type:'question',title:'Bind Online Payment',confirmButtonText:'Confirm',reverseButtons:true,showCancelButton:true,
            cancelButtonColor:'#ff6666',cancelButtonText:'Cancel',text: 'Confirm you want to set the selected bank account as your preferred online payment method.',
        }).then((result)=>{
			if (result.value) {
				swal({type:'info',title:'Bind Online Payment', onBeforeOpen: () => {
					Swal.showLoading();
					$.ajax({
						type:'POST',url:site.url+'/asset/php/User.php?action=bind-online-payment',data:formdata,cache:false,dataType:'JSON',
						success: function(response){
							var timeEnd = new Date().getTime();
							var timeDiff = timeEnd - timeStart;
							var tout = 0;
							if(timeDiff < 1000){tout=1000-timeDiff;}
							setTimeout(function() {
								if ('error' in response) {
									Swal.close();
									$.each(response.error, function(index, msg) {
										toastr.error(msg,'Error Notice!');
									});
								} else {
									if (response.status == 'error') {
										swal({type:'error',title:'Bind Online Payment Failed!',html: "<p>"+response.msg+"</p>"});
									} else {
										document.getElementById('newPayment').reset();
										swal({type:'success',title:'Bind Online Payment Successful!',html: "<p>"+response.msg+"</p>"});
										setTimeout(function() {
											window.location.href = '';
										}, 2000);
									}
								}
							}, tout);
						}
					});
					},allowOutsideClick:false,html: "<hr>Processing your request, please wait..."
				});
			}
		});
	});

	$(document).on('click', '.shop-method', function(e){
		e.preventDefault();
		var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
		var csrf = csrfMetaTag.getAttribute('content');
		var mid = $(this).attr('mid');
		var cnt = $(this).attr('idcnt');
		var sid = $('#shop-method-select'+cnt).val();
		swal({type:'question',title:'Bind Payment Method',confirmButtonText:'Continue',reverseButtons:true,showCancelButton:true,
            cancelButtonColor:'#ff6666',cancelButtonText:'Cancel',text: 'Confirm you want to bind this payment method to the selected shop',
        }).then((result)=>{
            if (result.value) {
				var timeStart = new Date().getTime();
				swal({ type: 'info',title:'Shop Payment Method',html:'<p>Binding payment method to shop, please wait...</p>',onBeforeOpen: () => {
					Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=bind-payment", data: {type:"shop",mid:mid,sid:sid,csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg});
				                }
				                if (response.status == "success") {
				                	$('#method-section'+cnt).load(location.href + " #method-section"+cnt+">*", "");
				                	swal({type:'success',title:'Shop Payment Method Set!',html: "<p>"+response.msg+"</p>",});
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
            }
        });
	});

	$(document).on('click', '.business-method', function(e){
		e.preventDefault();
		var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
		var csrf = csrfMetaTag.getAttribute('content');
		var mid = $(this).attr('mid');
		var cnt = $(this).attr('idcnt');
		var bid = $('#business-method-select'+cnt).val();
		swal({type:'question',title:'Bind Payment Method',confirmButtonText:'Continue',reverseButtons:true,showCancelButton:true,
            cancelButtonColor:'#ff6666',cancelButtonText:'Cancel',text: 'Confirm you want to bind this payment method to the selected business',
        }).then((result)=>{
            if (result.value) {
				var timeStart = new Date().getTime();
				swal({ type: 'info',title:'Business Payment Method',html:'<p>Binding payment method to business, please wait...</p>',onBeforeOpen: () => {
					Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=bind-payment", data: {type:"business",mid:mid,bid:bid,csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg});
				                }
				                if (response.status == "success") {
				                	$('#method-section'+cnt).load(location.href + " #method-section"+cnt+">*", "");
				                	swal({type:'success',title:'Business Payment Method Set!',html: "<p>"+response.msg+"</p>",});
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
            }
        });
	});

	$(document).on('click', '.chat-head', function(e) {
		e.preventDefault();
		var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
		var csrf = csrfMetaTag.getAttribute('content');
		var id = $(this).attr('id');
		window.history.replaceState(null, null, "?msg="+id);
		$('#chat-box').load(location.href + " #chat-box>*", function(){
			$('.inbox_chatting_box').scrollTop($('.inbox_chatting_box')[0].scrollHeight - $('.inbox_chatting_box')[0].clientHeight);
			$("div.m_notif."+id).text(0);
		});
		$.post(site.url+"/asset/php/User.php?action=open-chat",{csrf_token:csrf,id:id},"");
	});

	$(document).on('click', '.close-chathead', function(e) {
		e.preventDefault();
		const url = new URL(window.location);
		url.searchParams.delete('msg');
		window.history.replaceState(null, null, url.toString());
		$('#chat-box').load(location.href + " #chat-box>*", "");
	});

	if ($('input[id="session"]').length) {
		(async function ping() {
			var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
			var csrf = csrfMetaTag.getAttribute('content');
			$.post(site.url+"/asset/php/User.php?action=ping-online",{csrf_token:csrf}, await function(){
				setTimeout(ping,120000);
			}); 
		}());
	}

	$(document).on('click', '.user-chat', function(e) {
		e.preventDefault();
		var id = $(this).attr('id');
		var img = $(this).attr('img');
		var msg = $('#message').val();
		var dt = new Date();
        $.ajax({
            url: site.url+'/asset/php/User.php?action=user-chat',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),msg:msg,id:id},
            success: function(response){
            	if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
          			$('.chatting_content').append(
          			`<li class="reply first">
		              <div class="df justify-content-end">
		                <h5 class="title"><small class="body-color mr15">`+dt.toLocaleTimeString()+`</small> You</h5>
		                <img width="50px" height="50px" class="img-fluid align-self-end ms-3" src="`+site.url+`/asset/img/user/`+img+`" alt="business logo"/>
		              </div>
		              <p>`+msg+`</p>
		            </li>`);
		            $("#message").val('');
		            $('.inbox_chatting_box').scrollTop($('.inbox_chatting_box')[0].scrollHeight - $('.inbox_chatting_box')[0].clientHeight);
            	}
            }
        });
	});

	$(document).on('click', '.biz-chat', function(e) {
		e.preventDefault();
		var id = $(this).attr('id');
		var img = $(this).attr('img');
		var msg = $('#message').val();
		var dt = new Date();
        $.ajax({
            url: site.url+'/asset/php/User.php?action=biz-chat',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),msg:msg,id:id},
            success: function(response){
            	if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
          			$('.chatting_content').append(
          			`<li class="reply first">
		              <div class="df justify-content-end">
		                <h5 class="title"><small class="body-color mr15">`+dt.toLocaleTimeString()+`</small> You</h5>
		                <img width="50px" height="50px" class="img-fluid align-self-end ms-3" src="`+site.url+`/asset/img/user/`+img+`" alt="user photo"/>
		              </div>
		              <p>`+msg+`</p>
		            </li>`);
		            $("#message").val('');
		            $('.inbox_chatting_box').scrollTop($('.inbox_chatting_box')[0].scrollHeight - $('.inbox_chatting_box')[0].clientHeight);
            	}
            }
        });
	});

	if ($('#user-list').length) {
		setInterval(function(){
			$('#user-list').load(location.href + " #user-list>*", "");
		},20000);
	}

	// $(document).on('click', '.save-shipping', function(e){
	// 	e.preventDefault();
	// 	var err = false;
	// 	var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
	// 	var csrf = csrfMetaTag.getAttribute('content');
	// 	var sid = $(this).attr('sid');
	// 	var cnt = $(this).attr('id');
	// 	var shipLocs = $('#locs'+cnt).val();
	// 	if (shipLocs.length == 0) {
	// 		swal({type:'error',title:"Business Shipping",text:"Please select a shipping destination."});
	// 		return;
	// 	}
	// 	if ($('input[id="'+cnt+'"]').is(":checked")) {
	// 		swal({type:'error',title:"Business Free Shipping",text:"Please disable free shipping to continue."});
	// 		return;
	// 	}
	// 	(async () => {
	// 		const {value:formValues} = await swal({
	// 			type:'question',title:'Business Shipping Destinations',confirmButtonText:'Confirm',reverseButtons:true,showCancelButton:true,cancelButtonColor:'#ff6666',cancelButtonText:'Cancel',
    //             html:`<hr><p><label>Confirm your business ships to the selected destinations</label></p><p><label>Enter default shipping price below. You can edit individual prices later.</label><hr class="mb5"><input id="swal-input1" placeholder="2000" type="number" class="swal2-input number-only"></p>`,
    //             focusConfirm:false,
	// 			preConfirm: () => {
	// 			    if ($('#swal-input1').val() == '' || $('#swal-input1').val() < 1) {
	// 			    	toastr.error('Enter a valid price amount','Error Notice!');
	// 			    	err = true;
	// 			    }
	// 			}
	// 		})
	// 		if (formValues && err === false) {
	// 			var price = $('#swal-input1').val();
	// 			var timeStart = new Date().getTime();
	// 			swal({ type: 'info',title:'Business Shipping Destinations',html:'<p>Saving your business shipping destinations, please wait...</p>',onBeforeOpen: () => {
	// 				Swal.showLoading();
	// 	            $.ajax({
	// 		            type: "POST", url:site.url+"/asset/php/User.php?action=shipping", data: {sid:sid,price:price,locs:shipLocs,csrf_token:csrf}, cache: false, dataType: "JSON",
	// 		            success: function (response) {
	// 		            	var timeEnd = new Date().getTime();
	// 	                    var timeDiff = timeEnd - timeStart;
	// 	                    var tout = 0;
	// 	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	// 	                    setTimeout(function() {
	// 	                    	Swal.close();
	// 			                if (response.status == "error") {
	// 			                	swal({type:'error',title:response.msg});
	// 			                }
	// 			                if (response.status == "success") {
	// 			                	swal({type:'success',title:'Shipping Destinations Set!',html: "<p>"+response.msg+"</p>",});
	// 			                	setTimeout(function() {
	// 									window.location.href = '';
	// 								}, 1000);
	// 			                }
	// 	                    }, tout);
	// 		            }
	// 		        });
	// 	        },allowOutsideClick:false
	// 	        });
	// 		}
	// 	})()
	// });

	$(document).on('click', '.save-shipping', function(e){
		e.preventDefault();
		var err = false;
		var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
		var csrf = csrfMetaTag.getAttribute('content');
		var sid = $(this).attr('sid');
		var cnt = $(this).attr('id');
		var shipLocs = $('#locs'+cnt).val();
		if (shipLocs.length == 0) {
			swal({type:'error',title:"Business Shipping",text:"Please select a shipping destination."});
			return;
		}
		if ($('input[id="'+cnt+'"]').is(":checked")) {
			swal({type:'error',title:"Business Free Shipping",text:"Please disable free shipping to continue."});
			return;
		}
		swal({type:'question',title:'Business Shipping Destinations',confirmButtonText:'Confirm',reverseButtons:true,showCancelButton:true,
            cancelButtonColor:'#ff6666',cancelButtonText:'Cancel Order',text: 'Confirm your business ships to the selected destinations.',
        }).then((result)=>{
			if (result.value) {
				var timeStart = new Date().getTime();
				swal({ type: 'info',title:'Business Shipping Destinations',html:'<p>Saving your business shipping destinations, please wait...</p>',onBeforeOpen: () => {
					Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=shipping", data: {sid:sid,locs:shipLocs,csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg});
				                }
				                if (response.status == "success") {
				                	swal({type:'success',title:'Shipping Destinations Set!',html: "<p>"+response.msg+"</p>",});
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
			}
		});
	});

	$(document).on('change', '.ship-price', function(e) {
		e.preventDefault();
		var err = false;
		var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
		var csrf = csrfMetaTag.getAttribute('content');
		var shop = $(this).find(":selected").attr('shop');
		var state = $(this).find(":selected").val();
		(async () => {
			const {value:formValues} = await swal({
				type:'question',title:'Shipping Price & Period',confirmButtonText:'Save Price & Period',reverseButtons:true,showCancelButton:true,cancelButtonColor:'#ff6666',cancelButtonText:'Cancel',
                html:`<p><hr><label>Enter the price and number of days for shipping to `+state+`.</label><hr><label>Shipping Price</label><br><input id="swal-input1" type="number" placeholder="2000" class="swal2-input number-only"><br><label>Shipping Period</label><br><input id="swal-input2" type="number" placeholder="2 days" class="swal2-input number-only"></p>`,
                focusConfirm:false,
				preConfirm: () => {
				    if ($('#swal-input1').val() == '' || $('#swal-input1').val() < 1) {
				    	toastr.error('Enter a valid price amount','Error Notice!');
				    	err = true;
				    }
				    if ($('#swal-input2').val() == '' || $('#swal-input2').val() < 1) {
				    	toastr.error('Shipping period must not be less than 1 day','Error Notice!');
				    	err = true;
				    }
				}
			})
			if (formValues && err === false) {
				var price = $('#swal-input1').val();
				var days = $('#swal-input2').val();
				var timeStart = new Date().getTime();
				swal({ type: 'info',title:'Shipping Price & Period',html:'<p>Saving shipping price & period, please wait...</p>',onBeforeOpen: () => {
					Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=shipping-price", data: {shop:shop,price:price,days:days,state:state,csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg});
				                }
				                if (response.status == "success") {
				                	$('.ship-price').find(":selected").text(state + ' [' + naira(price) + '] [' + days + ' Day(s)]');
				                	$('.ship-price').selectpicker('destroy');
				                	$('.ship-price').selectpicker('render');
				                	swal({type:'success',title:'Shipping Price & Period Set!',html: "<p>"+response.msg+"</p>",});
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
			}
		})()
	});
	
	$(document).on('click', '#place-order', function(e){
		e.preventDefault();
		let method = $('input[name="method"]:checked').val();
		$('input[name="payment"]').val(method);
		let shipto = $('select[name="shipto"]').val();
		let overrideshipto = $('input[name="overrideshipto"]').is(':checked');
		if(!shipto || shipto.trim() === ''){
			if(!overrideshipto){
				swal({type:'error', title:'Missing Shipping Information', text:'Please select an address or fill the address form before placing your order.'});
				return;
			} else {
				let state = $('select[name="state"]').val();
				let lga = $('select[name="lga"]').val();
				let address = $('input[name="address"]').val();
				if (!state || state.trim() === '' || !lga || lga.trim() === '' || !address || address.trim() === '') {
					swal({type:'error', title:'Missing Address Information', text:'Please fill in State, City, and Address fields before placing your order.'});
					return;
				}
			}
		}
		$('#orderForm').submit();
	});

	$(document).on('submit', '#orderForm', function(e){
		e.preventDefault();
		formdata = request($(this).serialize());
		swal({type:'question',title:'Confirm Your Order',confirmButtonText:'Place Order',reverseButtons:true,showCancelButton:true,
            cancelButtonColor:'#ff6666',cancelButtonText:'Cancel Order',text: 'Confirm you want place this order, you will be redirected to the payment invoice.',
        }).then((result)=>{
            if (result.value) {
				var timeStart = new Date().getTime();
				swal({ type: 'info',title:'Placing Order',html:'<hr><p>Verifying & creating your order, please wait...</p><hr>',onBeforeOpen: () => {
					Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=place-order",data:formdata,cache:false,dataType:"JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg});
				                }
				                if (response.status == "success") {
				                	swal({type:'success',title:'Order Created Successfully!',html: "<p>"+response.msg+"</p>",});
				                	setTimeout(function() {
										window.location.href = site.url+'/order-invoice';
									}, 2000);
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
            }
        });
	});

	$(document).on('click', '.rbiz', function(e){
		e.preventDefault();
		var rate = $(this).attr('value');
		$('#rating-input').val(rate);
		for (var i = 1; i <= 5; i++) {
			if (i <= parseInt(rate,10)) {
				$('#i-star'+i).removeClass().addClass('fas fa-star');
			} else {
				$('#i-star'+i).removeClass().addClass('fal fa-star');
			}
		}
	});

	$(document).on('submit', '#reviewForm', function(e) {
    	e.preventDefault();
        formdata = request($(this).serialize());
        var timeStart = new Date().getTime();
        swal({type:'info',title:'Publish Review',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type:'POST',url:site.url+'/asset/php/User.php?action=review',data:formdata,cache:false,dataType:'JSON',
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type:'error',title:'Review Publish Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		document.getElementById('reviewForm').reset();
	                        		swal({type:'success',title:'Review Publish Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Saving your review, please wait..."
        });
	});

	$(document).on('click', '.print-invoice', function(e) {
		e.preventDefault();
		var pp = $(this).attr('name');
		var mystyle = '<link rel="stylesheet" href="'+site.url+'/asset/css/bootstrap.min.css"><link rel="stylesheet" href="'+site.url+'/asset/css/style.css"><link rel="stylesheet" href="'+site.url+'/asset/css/responsive.css">';
		let w = window.open();
		w.document.write(mystyle + $('#'+pp).html());
		w.print();
		w.close();
	});

	$(document).on('click', '.i-have-paid', async function(e) {
		e.preventDefault();
		var id = $(this).attr('id');
		$('#orderid').val(id);
		const dt = new DataTransfer();
		Swal.fire({
			title: 'Submit Proof of Payment',
			text: 'Do you want to upload your payment proof?',
			type: 'question',
			showCancelButton: true,
			confirmButtonText: 'Upload Proof',
			cancelButtonText: 'I Have No Proof',
			input: 'file',
			inputAttributes: {'accept': '*'},
			preConfirm: async (file) => {
				return new Promise( async (resolve, reject) => {
				    if (file) {
				      	const compressedFile = await justCompressImage(file, {quality:0.9,type:'image/jpeg'});
						dt.items.add(compressedFile);
				      	const reader = new FileReader();
				      	reader.onload = (e) => {
					        Swal.fire({
								title: 'Preview Proof of Payment',
								imageUrl: e.target.result,
								showCancelButton: true,
								confirmButtonText: 'Continue',
								cancelButtonText: 'Choose Another Proof'
					        }).then((result) => {
					          	if (result.value) {
					            	resolve(compressedFile);
					         	} else {
					            	reject('Choose Another Proof');  // Go back to the file selection prompt
					          	}
					        });
				    	};
				    	reader.readAsDataURL(compressedFile); // Read and show preview
				    } else {
				      	// No file selected
				    	swal({type:'error',title:'Invalid Proof',html: "<p>Your proof of payment is required.</p>"});
				    }
			 	});
			}
		}).then((result) => {
			if (result.value) {
				const dtt = new DataTransfer();
				dtt.items.add(result.value);
				// If file was confirmed, submit the form with the file
				const fileInput = document.getElementById('fileInput');
				fileInput.files = dtt.files;  // Set the file in the hidden form input
				$('#proofForm').submit();
			} else if (result.dismiss === Swal.DismissReason.cancel) {
			 	// If user chose to submit without a file
			  	$('#proofForm').submit();
			}
		}).catch(() => {
			// If they decided to change the file, reopen the SweetAlert2 prompt
			$('.i-have-paid').click();
		});
    });

	$(document).on('submit', '#proofForm', function(e) {
		e.preventDefault();
		formdata = new FormData(this);
		var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Proof of Payment',html: '<hr>Uploading your payment proof, please wait...<br><br><div class="progress" style="height:25px;"><div class="progress-bar" style="width:0%;"></div></div>',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type: 'POST', url: site.url+'/asset/php/User.php?action=proof',data:formdata,cache:false,dataType:'JSON',contentType:false,processData:false,
                    xhr: function() {
                        var xhr = new window.XMLHttpRequest();
                        xhr.upload.addEventListener("progress", function(evt) {
                            if (evt.lengthComputable) {
                                var percentComplete = Math.min((evt.loaded / evt.total) * 100, 100).toFixed(2);
                                $('.progress-bar').css('width', percentComplete + '%');
                                $('.progress-bar').text(percentComplete + '%');
                            }
                        }, false);
                        return xhr;
                    },
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                document.getElementById('proofForm').reset();
	                    setTimeout(function() {
	                        Swal.close();
				            if (response.status == 'success') {
				                swal({type:'success',title:'Proof of Payment',html: "<p>"+response.msg+"</p>"});
				                setTimeout(function() {
									window.location.href = '';
	                        	}, 1000);
				            } else if(response.status == 'error') {
				                swal({type:'error',title:'Proof of Payment Error',html: "<p>"+response.msg+"</p>"});
				            }
			            }, tout);
                    }
                });
            },allowOutsideClick:false
        });
	});

	$(document).on('click', '.acceptOrder', function(e) {
		e.preventDefault();
        const orderId = $(this).attr('order');
        $('#orderIdInput').val(orderId);
        $('#shippingPrice').val('');
        $('#shippingModal').modal('show');
    });

	// Update Shipping Price Handler
	$(document).on('click', '.updateShipping', function(e) {
		e.preventDefault();
		const orderId = $(this).attr('order');
		$('#orderIdInput').val(orderId);
		$('#shippingModal').modal('show');
	});

	$(document).on('click', '#confirmShipping', function(e) {
		e.preventDefault();
		const price = $('#shippingPrice').val();
        const id = $('#orderIdInput').val();

		swal({
			type:'question',
            position:'top',
            title:'Accept Order',
            confirmButtonText:'Accept',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you want to accept this order.',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Accept Order',onBeforeOpen: () => {
		            Swal.showLoading();
					$.ajax({
						url: site.url+'/asset/php/User.php?action=accept-order',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id,price:price},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Accept Order Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#shop-table').load(location.href + " #shop-table>*", "");
								$('#shippingModal').modal('hide');
	                    		swal({type:'success',title:'Order Accepted!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            },
						error: function() {
							swal({type:'error',title:'Request Failed!',html: "<p>An error occurred. Please try again.</p>"});
						}
					});
		        },allowOutsideClick:false,html: "<hr>Processing your request, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '.rejectOrder', function(e) {
		e.preventDefault();
		const id = $(this).attr('order');

		swal({
			type:'question',
            position:'top',
            title:'Reject Order',
            confirmButtonText:'Reject order',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Keep order',
            html: '<hr>Confirm you want to reject this order.<br>This action if confirmed cannot be reversed.<hr>',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Reject Order',onBeforeOpen: () => {
		            Swal.showLoading();
					$.ajax({
						url: site.url+'/asset/php/User.php?action=reject-order',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Reject Order Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#shop-table').load(location.href + " #shop-table>*", "");
	                    		swal({type:'success',title:'Order Rejected!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            },
						error: function() {
							swal({type:'error',title:'Request Failed!',html: "<p>An error occurred. Please try again.</p>"});
						}
					});
		        },allowOutsideClick:false,html: "<hr>Processing your request, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '#confirmPayment', function(e) {
		e.preventDefault();
		var id = $(this).attr('order');
		swal({
			type:'question',
            position:'top',
            title:'Confirm Payment',
            confirmButtonText:'Confirm',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you received payment for this order, this action cannot be reversed.',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Confirm Payment',onBeforeOpen: () => {
		            Swal.showLoading();
	                $.ajax({
			            url: site.url+'/asset/php/User.php?action=confirm-order',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Order Confirmation Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#orderbtns').load(location.href + " #orderbtns>*", "");
	                    		swal({type:'success',title:'Order Confirmed!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            }
			        });
		        },allowOutsideClick:false,html: "<hr>Confirming payment, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '#itemShipped', function(e) {
		e.preventDefault();
		var id = $(this).attr('order');
		swal({
			type:'question',
            position:'top',
            title:'Confirm Order Shipment',
            confirmButtonText:'Confirm',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Not Shipped',
            text: 'Confirm that items in this order has been shipped.',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Order Shipment',onBeforeOpen: () => {
		            Swal.showLoading();
	                $.ajax({
			            url: site.url+'/asset/php/User.php?action=confirm-shipment',type:'POST',cache: false,dataType:'JSON',
			            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
			            success: function(response){
			            	if (response.status == 'error') {
	                    		swal({type:'error',title:'Shipping Confirmation Failed!',html: "<p>"+response.msg+"</p>"});
	                    	} else {
	                    		$('#orderbtns').load(location.href + " #orderbtns>*", "");
	                    		swal({type:'success',title:'Order Shipment Confirmed!',html: "<p>"+response.msg+"</p>"});
	                    	}
			            }
			        });
		        },allowOutsideClick:false,html: "<hr>Confirming order shipment, please wait..."
		        });
            }
        });
	});

	$(document).on('click', '#showProof', async function(e){
        e.preventDefault();
        var pic = $(this).attr('img');
        data = '<br><img src="'+pic+'" width="100%"><br><br>';
        swal({
            position:'top',
            title:'Proof of Payment',
            confirmButtonText:'Close',
            html: data,
        });
    });

	$(document).on('click', '.showSellerInfo', async function(e){
    	e.preventDefault();
    	var phone = $(this).attr('p1');
		var phone2 = $(this).attr('p2');
		var email = $(this).attr('at');
    	var timeStart = new Date().getTime();
    	swal({ type: 'info',title:'Seller Information',html:'<p>Getting business information, please wait...</p>',onBeforeOpen: async () => { Swal.showLoading();
			$('#biz-phone1').text(phone);
			$('#biz-phone2').text(phone2);
			$('#biz-email').text(email);
			$('#biz-phone1').attr('href','tel:'+phone);
			$('#biz-phone2').attr('href','tel:'+phone2);
			$('#biz-email').attr('href','mailto:'+email);
			var timeEnd = new Date().getTime();
			var timeDiff = timeEnd - timeStart;
			var tout = 0;
			if(timeDiff < 2000){tout=2000-timeDiff;}
			setTimeout(function () {
				Swal.close();
				$('body').addClass('contactseller-hidden-sidebar-content');
			}, tout);
        },allowOutsideClick:false
        });
    });
    
    
    
    
    
	
	
	
	
	
	
	
	
	
	
	
	// MY CODE STARTS  HERE

    $(document).on('submit', '#accountForm', function(e) {
		e.preventDefault();
	    var formdata = request($(this).serialize());
	    var timeStart = new Date().getTime();
	    swal({ type: 'info',title:'Edit Account',
	        onBeforeOpen: () => {
	            Swal.showLoading();
	            $.ajax({
	                type: 'POST', url: site.url+'/asset/php/User.php?action=edit-account', data: formdata, cache: false, dataType: 'JSON',
	                success: function(response){
	                	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type: 'error',title:'Account Changes Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		swal({type: 'success',title:'Account Changes Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
	                    }, tout);
	                }
	            });
	        },allowOutsideClick:false,html: "<hr>Saving account changes, please wait..."
	    });
	});

	$(document).on('submit', '#updatePass', function(e) {
		e.preventDefault();
	    var formdata = request($(this).serialize());
	    var timeStart = new Date().getTime();
	    swal({ type: 'info',title:'Edit Password',
	        onBeforeOpen: () => {
	            Swal.showLoading();
	            $.ajax({
	                type: 'POST', url: site.url+'/asset/php/User.php?action=edit-pass', data: formdata, cache: false, dataType: 'JSON',
	                success: function(response){
	                	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type: 'error',title:'Password Changes Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		$('#updatePass')[0].reset();
	                        		swal({type: 'success',title:'Password Changes Successful!',html: "<p>"+response.msg+"</p>"});
	                        	}
	                        }
	                    }, tout);
	                }
	            });
	        },allowOutsideClick:false,html: "<hr>Saving password changes, please wait..."
	    });
	});

	$(document).on('click', '#sellerBtn', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
		swal({
			type:'question',
            position:'top',
            title:'Convert to Business Account?',
            confirmButtonText:'Yes! I am sure',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'You cannot revert your account after this conversion',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Converting Account',
			        onBeforeOpen: () => {
			            Swal.showLoading();
		                $.ajax({
				            url: site.url+'/asset/php/User.php?action=convert-account',type:'POST',cache: false,dataType:'JSON',
				            data:{csrf_token:$('meta[name="csrf_token"]').attr('content')},
				            success: function(response) {
				            	var timeEnd = new Date().getTime();
			                    var timeDiff = timeEnd - timeStart;
			                    var tout = 0;
			                    if(timeDiff < 1000){tout=1000-timeDiff;}
			                    setTimeout(function() {
			                    	Swal.close();
					            	if ('error' in response) {
					                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
					                } else {
			          					swal({
			          						type:'success',
			          			            position:'center',
			          			            title:'You successfully switched to a business account.',
			          			            confirmButtonText:'Okay',
			          			            allowOutsideClick:false,
			          			            text: response.msg,
			          			        }).then((result)=>{
			          			            if (result.value) {
			    			          			var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
			    			          			var csrf = csrfMetaTag.getAttribute('content');
			    	          			        $.ajax({
			    	          			            url: site.url+'/asset/php/Auth.php?action=logout-user',
			    	          			            type: 'POST',cache: false,dataType: 'JSON',data: {csrf_token:csrf},
			    	          			            success: function(response){
			    	          							if(response.code === 0) {
			    	          								localStorage.clear();
			    	          								setTimeout(function() {
			    	          									window.location.href = site.url;
			    	          								}, 0);
			    	          							}
			    	          			            }
			    	          			        });
			          			            }
			          			        });
					            	}
					            }, tout);
			                }
			            });
			        },allowOutsideClick:false,html: "<hr>Please wait a moment..."
			    });
	        }
        });
	});

	$(document).on('click', '#wishClose', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
		swal({
			type:'question',
            position:'top',
            title:'Remove Item from wishlist?',
            confirmButtonText:'Yes! Remove it',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Item will be removed permanently',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Updating Wishlist',
			        onBeforeOpen: () => {
			            Swal.showLoading();
		                $.ajax({
				            url: site.url+'/asset/php/User.php?action=remove-wishlist',type:'POST',cache: false,dataType:'JSON',
				            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),"id":$(this).attr('name')},
				            success: function(response) {
			            		var timeEnd = new Date().getTime();
			            	    var timeDiff = timeEnd - timeStart;
			            	    var tout = 0;
			            	    if(timeDiff < 1000){tout=1000-timeDiff;}
			            	    setTimeout(function() {
			            	    	Swal.close();
					            	if ('error' in response) {
					            	    Swal.close();
					            	    $.each(response.error, function(index, msg) {
					            	        toastr.error(msg,'Error Notice!');
					            	    });
					            	} else {
					            		if (response.status == 'error') {
					            			swal({type: 'error',title:'Failed to Remove Item from Wishlist!',html: "<p>"+response.msg+"</p>"});
					            		} else {
					            			$('#wishList').load(location.href + " #wishList>*", "");
					            			toastr.success('Item has been removed from wishlist.','Wishlist Updated!');
					            		}
					            	}
					           }, tout);
			                }
			            });
			        },allowOutsideClick:false,html: "<hr>Please wait..."
			    });
	        }
        });
	});

	$(document).on('click', '#confirmOrder', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
		var order = $(this).attr('name');
		swal({
			type:'question',
            position:'center',
            title:'Are you sure you want to confirm this Order?',
            confirmButtonText:'Yes! Confirm',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm order with ID: '+order.replace('OID-','')+'?',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Confirming Delivery',
            	    onBeforeOpen: () => {
            	        Swal.showLoading();
		                $.ajax({
				            url: site.url+'/asset/php/User.php?action=confirm-orda',type:'POST',cache: false,dataType:'JSON',
				            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),"id":$(this).attr('name')},
				            success: function(response) {
				            	var timeEnd = new Date().getTime();
			                    var timeDiff = timeEnd - timeStart;
			                    var tout = 0;
			                    if(timeDiff < 1000){tout=1000-timeDiff;}
			                    setTimeout(function() {
			                    	Swal.close();
					            	if ('error' in response) {
					            	    Swal.close();
					            	    $.each(response.error, function(index, msg) {
					            	        toastr.error(msg,'Error Notice!');
					            	    });
					            	} else {
					            		if (response.status == 'error') {
					            			swal({type: 'error',title:'Failed to confirm order!',html: "<p>"+response.msg+"</p>"});
					            		} else {
					            			$('.table').load(location.href + " .table>*", "");
					            			toastr.success('Delivery Order has been Confirmed.','Order Confirmed!');
					            		}
					            	}
					            }, tout);
			                }
			            });
			        },allowOutsideClick:false,html: "<hr>Please wait..."
			    });
	        }
        });
	});

	$(document).on('click', '#cancelOrder', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
		var order = $(this).attr('name');
		swal({
			type:'question',
            position:'center',
            title:'Are you sure you want to cancel this Order?',
            confirmButtonText:'Yes! Cancel it',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Cancel order with ID: '+order.replace('OID-','')+'?',
        }).then((result)=>{
            if (result.value) {
            	swal({ type: 'info',title:'Cancelling your order',
            	    onBeforeOpen: () => {
            	        Swal.showLoading();
		                $.ajax({
				            url: site.url+'/asset/php/User.php?action=cancel-order',type:'POST',cache: false,dataType:'JSON',
				            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),"id":$(this).attr('name')},
				            success: function(response) {
				            	var timeEnd = new Date().getTime();
			                    var timeDiff = timeEnd - timeStart;
			                    var tout = 0;
			                    if(timeDiff < 1000){tout=1000-timeDiff;}
			                    setTimeout(function() {
			                    	Swal.close();
					            	if ('error' in response) {
					            	    Swal.close();
					            	    $.each(response.error, function(index, msg) {
					            	        toastr.error(msg,'Error Notice!');
					            	    });
					            	} else {
					            		if (response.status == 'error') {
					            			swal({type: response.type,title:response.title,html: "<p>"+response.msg+"</p>"});
					            		} else {
					            			$('.table').load(location.href + " .table>*", "");
					            			toastr.success('Your order has been cancelled.','Order Cancelled!');
					            		}
					            	}
					            }, tout);
			                }
			            });
			        },allowOutsideClick:false,html: "<hr>Please wait..."
			    });
	        }
        });
	});

	$(document).on('click', '#disputeOrder', function(e) {
    	e.preventDefault();
    	var err = false;
    	var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    	var csrf = csrfMetaTag.getAttribute('content');
    	(async () => {
			const {value:formValues} = await swal({
				type: 'question',
				title: 'Open Dispute',
				confirmButtonText:'Open',
                reverseButtons:true,
                showCancelButton:true,
                cancelButtonColor:'#ff6666',
                cancelButtonText:'Cancel',
                allowOutsideClick:false,
                html:`<label>Select your reason for dispute.</label>
                	<select id="swal-select" class="swal2-input">
                		<option value="">Reason....</option>
                		<option>Wrong Product</option>
                		<option>Product Not Working</option>
                		<option>Wrong Product Specs</option>
                		<option value="Other">Other: [Enter details in chat]</option>
                	</select>`,
                focusConfirm:false,
				preConfirm: () => {
				    if ($('#swal-select').val() == '' || $('#swal-select').val().length < 3) {
				    	toastr.error('Select a reason for dispute','Error Notice!');
				    	err = true;
				    }
				}
			})
			if (formValues && err === false) {
				var timeStart = new Date().getTime();
				var reason = $('#swal-select').val();
				swal({ type: 'info',title:'Opening Dispute',html:'<p>Getting order details, please wait...</p>',onBeforeOpen: () => { Swal.showLoading();
		            $.ajax({
			            type: "POST", url:site.url+"/asset/php/User.php?action=open-dispute", data: {reason:reason,order_id:$(this).attr("name"),csrf_token:csrf}, cache: false, dataType: "JSON",
			            success: function (response) {
			            	var timeEnd = new Date().getTime();
		                    var timeDiff = timeEnd - timeStart;
		                    var tout = 0;
		                    if(timeDiff < 1000){tout=1000-timeDiff;}
		                    setTimeout(function() {
		                    	Swal.close();
				                if (response.status == "error") {
				                	swal({type:'error',title:response.msg})
				                }
				                if (response.status == "success") {
				                	swal({type:'success',title:'Dispute Opened!',html: "<p>"+response.msg+"</p>",});
				                	setTimeout(function() {
				                		window.location.href = site.url+"/en/account/dispute?msg="+response.chatid;
				                	}, 2000);
				                }
		                    }, tout);
			            }
			        });
		        },allowOutsideClick:false
		        });
			}
		})()
    });

	$(document).on('click', '.biz-chat-dispute', function(e) {
		e.preventDefault();
		var id = $(this).attr('id');
		var img = $(this).attr('img');
		var msg = $('#message').val();
		var dt = new Date();
        $.ajax({
            url: site.url+'/asset/php/User.php?action=biz-chat-dispute',type:'POST',cache: false,dataType:'JSON',
            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),msg:msg,id:id},
            success: function(response){
            	if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
          			$('.chatting_content').append(
          			`<li class="reply first">
		              <div class="df justify-content-end">
		                <h5 class="title"><small class="body-color mr15">`+dt.toLocaleTimeString()+`</small> You</h5>
		                <img width="50px" height="50px" class="img-fluid align-self-end ms-3" src="`+site.url+`/asset/img/user/`+img+`" alt="user photo"/>
		              </div>
		              <p>`+msg+`</p>
		            </li>`);
		            $("#message").val('');
		            $('.inbox_chatting_box').scrollTop($('.inbox_chatting_box')[0].scrollHeight - $('.inbox_chatting_box')[0].clientHeight);
            	}
            }
        });
	});

	$(document).on('submit', '#newAddressForm', function(e) {
		e.preventDefault();
		var timeStart = new Date().getTime();
        formdata = request($(this).serialize());
        swal({ type: 'info',title:'Update Address Book', onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({ url: site.url+'/asset/php/User.php?action=new-address',type:'POST',cache:false,dataType:'JSON',data:formdata,
                success: function(response){
                	var timeEnd = new Date().getTime();var timeDiff = timeEnd - timeStart;var tout = 0;if(timeDiff < 1000){tout=1000-timeDiff;}
                    setTimeout(function() {
                    	if ('error' in response) {
                    		Swal.close();
                            $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!');});
                        } else {
                        	document.getElementById('newAddressForm').reset();
                        	$('#address-list').load(location.href + " #address-list>*", "");
                        	$('.flaticon-close').click();
                        	swal({type: 'success',title:'New Address Added!',html: "<p>"+response.msg+"</p>",}).then((result)=>{
                    			window.location.reload();
                    		});
                    		setTimeout(function() {window.location.reload();}, 2000);
                        }
					}, tout);
                }
            });
            },allowOutsideClick:false,html: "<hr>Adding new address, please wait..."
        });
	});

	$(document).on('submit', '#editAddressForm', function(e) {
    	e.preventDefault();
        formdata = request($(this).serialize());
        var timeStart = new Date().getTime();
        swal({ type: 'info',title:'Edit Address Details',
            onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type:'POST',url:site.url+'/asset/php/User.php?action=edit-address',data:formdata,cache:false,dataType:'JSON',
                    success: function(response){
                    	var timeEnd = new Date().getTime();
	                    var timeDiff = timeEnd - timeStart;
	                    var tout = 0;
	                    if(timeDiff < 1000){tout=1000-timeDiff;}
	                    setTimeout(function() {
	                        if ('error' in response) {
	                            Swal.close();
	                            $.each(response.error, function(index, msg) {
	                                toastr.error(msg,'Error Notice!');
	                            });
	                        } else {
	                        	if (response.status == 'error') {
	                        		swal({type:'error',title:'Address Changes Failed!',html: "<p>"+response.msg+"</p>"});
	                        	} else {
	                        		$('#address-list').load(location.href + " #address-list>*", "");
	                        		$('.flaticon-close').click();
	                        		swal({type: 'success',title:'Address Update Successful',html: "<p>"+response.msg+"</p>",}).then((result)=>{
	                        			window.location.reload();
	                        		});
	                        		setTimeout(function() {window.location.reload();}, 2000);
	                        	}
	                        }
                        }, tout);
                    }
                });
            },allowOutsideClick:false,html: "<hr>Saving address changes, please wait..."
        });
	});

	$(document).on('click', '.delete-address', function(e) {
		e.preventDefault();
		var id = $(this).attr('name');
		swal({
			type:'question',
            position:'top',
            title:'Confirm Delete Address',
            confirmButtonText:'Delete Address',
            reverseButtons:true,
            showCancelButton:true,
            cancelButtonColor:'#ff6666',
            cancelButtonText:'Cancel',
            text: 'Confirm you want to delete this address',
        }).then((result)=>{
            if (result.value) {
                $.ajax({
		            url: site.url+'/asset/php/User.php?action=delete-address',type:'POST',cache: false,dataType:'JSON',
		            data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:id},
		            success: function(response) {
		            	if ('error' in response) {
		                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
		                } else {
		          			$('#address-list').load(location.href + " #address-list>*", "");
		          			$.each(response.success, function(index, msg) { toastr.success(msg,'Successful'); });
                    		setTimeout(function() {window.location.reload();}, 2000);
		            	}
		            }
		        });
	        }
        });
	});

});

function editAddr(no,info,address,addr_id,state,lga){
	$("#no").html(no);
	$("#info").html(info);
	$("#address").html(address);
	$("#addr_id").val(addr_id);
	$("#pState0").val(state);

    $("#pCity0 > *").slice(1).remove();
	for (i = 0; i < cities[state].length; i++) {
		$("#pCity0").append($("<option></option>").text(cities[state][i]));
	}
	$('#pCity0').selectpicker('refresh');
    $('#pCity0').selectpicker('val', lga);
}