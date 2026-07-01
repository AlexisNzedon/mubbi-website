var site = {url:"https://mubbi.com.ng/Project",user_url:"https://mubbi.com.ng"};
toastr.options={"closeButton": true,"debug": false,"newestOnTop": true,"progressBar": true,"positionClass": "toast-top-right","preventDuplicates": false,"onclick": null,"showDuration": "300","hideDuration": "1000","timeOut": "5000","extendedTimeOut": "3000","showEasing": "swing","hideEasing": "linear","showMethod": "fadeIn","hideMethod": "fadeOut"}

// Append csrf token to form data (global function)
function request(formData) {
    var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    if(csrfMetaTag) {
        formData += '&csrf_token='+csrfMetaTag.getAttribute('content');
    }
    return formData;
}

$(document).ready(function() {

$(document).on('submit', '#loginForm', function(e){
    e.preventDefault();
    var formdata = request($(this).serialize());
    Swal.fire({type: 'info',title: 'Verifying your details.....',allowOutsideClick: false,html: '<hr>Logging you in to the system, please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            type: 'POST',dataType: 'JSON', data: formdata, url: site.url+'/assets/php/Auth.php?action=login-account',
            success: function(response){
                if('code' in response){
                    setTimeout(function () {
                        switch(response.code) {
                            case 0:
                                $('#loginForm')[0].reset();
                                Swal.close();toastr.success('Please wait, you will be redirected shortly','Login Validation Successful!');
                                setTimeout(function() {window.location.href = site.url+'/Dashboard';}, 3000);
                                break;
                            case 1:
                                Swal.close();toastr.error('Incorrect username or password','Error Notice!');
                                break;
                            case 2:
                                Swal.close();toastr.error('Account not found. Please check your email','Error Notice!');
                                break;
                            case 3:
                                Swal.close();swal({type: 'error',title:'Account Disabled!!!',html: "<p>Your account has been disabled, please contact administartor</p>",});
                                break;
                            case 4:
                                Swal.close();swal({type: 'error',title:'Account Deleted',html: "<p>Your account has been deleted by administrator",});
                                break;
                            case 5:
                                Swal.close();swal({type: 'warning',title:'Account Pending Activation',html: "<p>Please check your email for details",});
                                break;
                            default:
                                Swal.close();toastr.error('An unknown error occurred. Please try again later','Error Notice!');
                        }
                    }, 2000);
                }else{
                    Swal.fire(response.error, response.msg, 'error');
                }
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },
    });
});

$(document).on('submit','#createAcc', function(e){
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Creating Account',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/Auth.php?action=new-account',
            type: 'POST',dataType: 'JSON', data: formdata,
            success: function(response){
                    setTimeout(function () {
                        Swal.close();
                        if (response.status == 'success') {
                            toastr.success('You will be redirected shortly','Registeration Successful!!!');
                            setTimeout(function() {window.location.href = site.url+'/Dashboard';}, 3000);
                        } else if(response.status == 'warn') {
                            toastr.warning(response.msg,'Error Notice!');
                        } else if(response.status == 'error') {
                           toastr.error(response.msg,'Error Notice!');
                        }
                    }, 2000);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },
    });
});

$(document).on('click', '#logOut', function(e) {
    var formData = new FormData();
    formData = request(formData);
    $('#logOut').html('Processing.....');
    $.ajax({
        url: site.url+'/assets/php/Auth.php?action=logout-user',
        type: 'POST',cache: false,dataType: 'JSON',
        data: formData,
        success: function(response){
            if(response.code === 0) {
                setTimeout(function() {
                    window.location.href = site.url+'/';
                    $('#logOut').html('Proceed');
                }, 1500);
            }
        }
    });
});

$(document).on('change', '#cat_id', function(e) {
    var cat = $(this).val();
    if(cat == 0){
        $('#groupInput,#sub_div,#sub_div_name,#sub_sub_div').attr('hidden',true);
        $('.cat_div_name').removeAttr('hidden');
    }else{
        Swal.fire({type: 'info',title: 'Loading Categories',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
            Swal.showLoading();
            $('.cat_div_name').attr('hidden',true);
            var formdata = request(cat);
            $.ajax({
                url: site.url+'/assets/php/User.php?action=getCategory',
                type: 'POST', data: {"cat_id": cat, "csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                success: function(data){
                    setTimeout(function () {
                        Swal.close();
                        $('#sub_cat').html(data);
                        $('#groupInput,#sub_div,#sub_div_name,#addToArray,#addToNewArray').removeAttr('hidden');
                    }, 500);
                }, error: function(){
                    Swal.fire('Failed to process request', 'Please try again', 'warning');
                }
            });
        },
        });
    }
});

var jsarr = [];var result = {};
$(document).on('click','#addToNewArray', function(e){
    Swal.fire({type: 'info',title: 'Adding to Array',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        if($('#input_name').val() != ''){
            // Take current array/object from #arrData (no need to click addToArray first)
            var arrDataVal = $('#arrData').val().trim();
            var currentObj = {};
            if (arrDataVal !== '') {
                try {
                    var parsed = JSON.parse(arrDataVal);
                    currentObj = (parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed)) ? parsed : {};
                } catch (err) {
                    currentObj = {};
                }
            } else {
                currentObj = result;
            }

            const jsobj = {};
            jsobj[jsarr.length + 1] = currentObj;

            jsarr.push(jsobj);

            data = JSON.stringify(jsarr);
            $('#arrDataMain').val(data);

            setTimeout(function () {
                Swal.close();
                toastr.success('Category has been created','Category Created Successfully!');
                result = {};
                $("#arrData").val("");
            }, 500);
        }else{
            setTimeout(function () {
                Swal.close();
                toastr.warning('Input name and placeholder can not be empty','Empty Fields!');
            }, 500);
        }
    },
    });
});

$('#addToArray').on('click', function(){
    var key = $('#inputAttr').val().trim();
    var value = $('#attrName').val().trim();
    
    if (key !== '' && value !== '') {
        result[key] = value;
        $('#arrData').val(JSON.stringify(result));
        $('#attrName').val('');
    }
});

$(document).on('submit','#sub-form', function(e){
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Creating new category',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = new FormData(this);
        const csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
        formdata.append('csrf_token',csrfMetaTag.getAttribute('content'));
        $.ajax({
            url: site.url+'/assets/php/User.php?action=newSub',
            type: 'POST',cache:false,dataType:'JSON',contentType:false,processData:false,data:formdata,
            success: function(response){
                    jsarr = [];result = {};
                    setTimeout(function () {
                        Swal.close();
                        if (response.status == 'success') {
                            toastr.success('Category has been created','Category Created Successfully!');
                            $('#sub-form')[0].reset();
                            // $('.table').load(location.href +" .table>*", "");
                            setTimeout(function () {
                                // location.reload();
                            },1000)
                        } else if(response.status == 'error') {
                            toastr.error('Please check the category and try again','Error Notice!');
                        }
                    }, 2000);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },
    });
});

$(document).on('submit','#createADM', function(e){
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Registering new Admin',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/User.php?action=regADM',
            type: 'POST',dataType: 'JSON', data: formdata,
            success: function(response){
                    setTimeout(function () {
                        Swal.close();
                        if (response.status == 'success') {
                            $('#close').click();
                            toastr.success('Admin has been created','Success!');
                            $('#createADM')[0].reset();
                            $('.table').load(location.href +" .table>*", "");
                        } else if(response.status == 'error') {
                            toastr.error(response.msg,'Error Notice!');
                        }
                    }, 2000);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },
    });
});

$(document).on('submit','#changeAcc', function(e){
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Updating Your Details',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/User.php?action=AccChange',
            type: 'POST',dataType: 'JSON', data: formdata,
            success: function(response){
                    setTimeout(function () {
                        Swal.close();
                        if (response.status == 'success') {
                            toastr.success(response.msg,'Success!');
                        } else if(response.status == 'error') {
                            toastr.error(response.msg,'Error Notice!');
                        }
                    }, 2000);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },
    });
});

$(document).on('submit','#changePass', function(e){
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Updating Password',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/User.php?action=PassChange',
            type: 'POST',dataType: 'JSON', data: formdata,
            success: function(response){
                    setTimeout(function () {
                        Swal.close();
                        if (response.status == 'success') {
                            toastr.success(response.msg,'Success!');
                        } else if(response.status == 'error') {
                            toastr.error(response.msg,'Error Notice!');
                        }else{
                            toastr.warning(response.msg,'Warning Notice!');
                        }
                    }, 2000);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },
    });
});

$('#searchBtn').on('click', function(){
    var search;
    if($('#search').val() == ''){
        search = "all";
    }else{
        search = $('#search').val();
    }
    Swal.fire({type: 'info',title: 'Loading Items',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({
                url: site.url+'/assets/php/User.php?action=getItems',
                type: 'POST', data: {"search": $('#search').val(), "csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                success: function(data){
                    setTimeout(function () {
                        Swal.close();
                        $('#searchResult').html(data);
                    }, 500);
                }, error: function(){
                    Swal.fire('Failed to process request', 'Please try again', 'warning');
                }
            });
        },
    });
});

$('#searchBus').on('click', function(){
    var search;
    if($('#search').val() == ''){
        search = "all";
    }else{
        search = $('#search').val();
    }
    Swal.fire({type: 'info',title: 'Loading Search Result',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({
                url: site.url+'/assets/php/User.php?action=getBusiness',
                type: 'POST', data: {"search": $('#search').val(), "csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                success: function(data){
                    setTimeout(function () {
                        Swal.close();
                        $('#searchResult').html(data);
                    }, 500);
                }, error: function(){
                    Swal.fire('Failed to process request', 'Please try again', 'warning');
                }
            });
        },
    });
});

$('#searchMembers').on('click', function(){
    var search;
    if($('#search').val() == ''){
        search = "all";
    }else{
        search = $('#search').val();
    }
    Swal.fire({type: 'info',title: 'Loading Search Result',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({
                url: site.url+'/assets/php/User.php?action=getMembers',
                type: 'POST', data: {"search": $('#search').val(), "csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                success: function(data){
                    setTimeout(function () {
                        Swal.close();
                        $('#searchResult').html(data);
                    }, 500);
                }, error: function(){
                    Swal.fire('Failed to process request', 'Please try again', 'warning');
                }
            });
        },
    });
});

// Version Manager Search
$('#searchBtn').on('click', function(){
    var search;
    if($('#search').val() == ''){
        search = "all";
    }else{
        search = $('#search').val();
    }
    Swal.fire({type: 'info',title: 'Loading Versions',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
            Swal.showLoading();
            $.ajax({
                url: site.url+'/assets/php/User.php?action=getVersions',
                type: 'POST', data: {"search": $('#search').val(), "csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                success: function(data){
                    setTimeout(function () {
                        Swal.close();
                        $('#searchResult').html(data);
                    }, 500);
                }, error: function(){
                    Swal.fire('Failed to process request', 'Please try again', 'warning');
                }
            });
        },
    });
});

$(document).on('click', 'button[data-action]', function(){
    var tbl = $(this).data('table');
    var id = $(this).data('id');
    var id_value = $(this).data('id-value');
    var data = $(this).data('value-data');
    var value = $(this).data('value');
    var qn = $(this).data('qn');
    var refresh = $(this).data('refresh');
    swal({
      title: "Do you want to "+qn+"?",
      type: "question",
      showCancelButton: true,
      confirmButtonText: "Yes, Update it!"
    }).then((result) => {
      if (result.value) {
        Swal.fire({type: 'info',title: 'Updating Request ',allowOutsideClick: false,html: '<hr>Please wait while the process completes',onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/assets/php/User.php?action=update',
                    type: 'POST',dataType: 'JSON', data: {tbl, data, value, id, id_value,"csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                    success: function(response){
                            setTimeout(function () {
                                Swal.close();
                                if (response.status == 'success') {
                                    toastr.success('Update has been executed successfully','Update Executed Successfully!');
                                    $(refresh).load(location.href +" "+ refresh +">*", "");
                                } else if(response.status == 'error') {
                                    toastr.error('Please try again','Error Notice!');
                                }
                            }, 1000);
                    }, error: function(){
                        Swal.fire('Failed to process request', 'Please try again', 'warning');
                    }
                });
            },
            });
      } else if (result.isDenied) {
        Swal.fire("Changes are not saved", "", "info");
      }
    });
});

$(document).on('keypress','#search',function(e){
    if(e.which == 13){
        if($('#searchMembers').length){ $('#searchMembers').click(); }
        else if($('#searchBus').length){ $('#searchBus').click(); }
        else if($('#searchShopOwners').length){ $('#searchShopOwners').click(); }
    }
});

// Marketer Management
$(document).on('submit','#createMarketer', function(e){
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Creating Marketer Account',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = new FormData();
        formdata.append('firstname', $('[name="firstname"]').val());
        formdata.append('lastname', $('[name="lastname"]').val());
        formdata.append('email', $('[name="email"]').val());
        formdata.append('phone', $('[name="phone"]').val());
        formdata.append('password', $('[name="password"]').val());
        formdata.append('referral_code', $('[name="referral_code"]').val());
        formdata.append('csrf_token', document.querySelector('meta[name="csrf_token"]').getAttribute('content'));
        
        $.ajax({
            url: site.url+'/assets/php/User.php?action=createMarketer',
            type: 'POST',
            cache: false,
            dataType: 'JSON',
            contentType: false,
            processData: false,
            data: formdata,
            success: function(response){
                setTimeout(function () {
                    Swal.close();
                    if (response.success) {
                        toastr.success(response.success[0],'Success!');
                        $('#createMarketer')[0].reset();
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else if(response.error) {
                        var errorMsg = response.error.join('<br>');
                        toastr.error(errorMsg,'Error Notice!');
                    }
                }, 2000);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});

$('#searchMarketers').on('click', function(){
    var search;
    if($('#search').val() == ''){
        search = "all";
    }else{
        search = $('#search').val();
    }
    Swal.fire({type: 'info',title: 'Loading Search Result',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/User.php?action=getMarketers',
            type: 'POST',
            data: {"search": search, "csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
            success: function(data){
                setTimeout(function () {
                    Swal.close();
                    $('#searchResult').html(data);
                }, 500);
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});

$(document).on('click','.show-pass', function(e){
    var x = $(".pass").attr('type');
    if (x === "password") {
        $('.pass').attr('type','text');
    } else {
        $('.pass').attr('type','password');
    }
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
    $.post(site.url+"/assets/php/User.php?action=open-chat",{csrf_token:csrf,id:id},"");
});

$(document).on('click', '.close-chathead', function(e) {
    e.preventDefault();
    const url = new URL(window.location);
    url.searchParams.delete('msg');
    window.history.replaceState(null, null, url.toString());
    $('#chat-box').load(location.href + " #chat-box>*", "");
});

$(document).on('submit', '#replyForm', function(e) {
    e.preventDefault();
    var id = $('.support-chat').attr('id');
    var msg = $('#message').val();
    var dt = new Date();
    $.ajax({
        url: site.url+'/assets/php/User.php?action=support-chat',type:'POST',cache: false,dataType:'JSON',
        data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),msg:msg,id:id},
        success: function(response){
            if ('error' in response) {
                $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
            } else {
                $('.chatting_content').append(
                `<div class="direct-chat-msg right mb-30">
                  <div class="clearfix mb-15"></div>
                  <div class="direct-chat-text">
                    <p>`+msg+`</p>
                  </div>
                </div>`);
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

$(document).on('submit', '#update-email', function(e) {
    e.preventDefault();
    var formdata = request($(this).serialize());
    Swal.fire({type: 'info',title: 'Updating Records!',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/User.php?action=update-email',type:'POST',cache: false,dataType:'JSON',
            data:formdata,
            success: function(response){
                Swal.close();
                if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
                    toastr.success(response.success,'Success!');
                }
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});

$(document).on('submit', '#update-password', function(e) {
    e.preventDefault();
    var formdata = request($(this).serialize());
    Swal.fire({type: 'info',title: 'Updating Records!',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/User.php?action=update-password',type:'POST',cache: false,dataType:'JSON',
            data:formdata,
            success: function(response){
                Swal.close();
                if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
                    toastr.success(response.success,'Success!');
                    $('#update-password')[0].reset();
                }
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});

$(document).on('submit', '#update-profile', function(e) {
    e.preventDefault();
    var formdata = request($(this).serialize());
    Swal.fire({type: 'info',title: 'Updating Records!',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/User.php?action=update-profile',type:'POST',cache: false,dataType:'JSON',
            data:formdata,
            success: function(response){
                Swal.close();
                if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
                    toastr.success(response.success,'Success!');
                }
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});

// Version Manager Forms
$(document).on('submit', '#addVersionForm', function(e) {
    e.preventDefault();
    var formdata = request($(this).serialize());
    Swal.fire({type: 'info',title: 'Adding New Version',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/User.php?action=addVersion',type:'POST',cache: false,dataType:'JSON',
            data:formdata,
            success: function(response){
                Swal.close();
                if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
                    toastr.success(response.success,'Success!');
                    $('#addVersionModal').modal('hide');
                    $('#addVersionForm')[0].reset();
                    $('.version-filter').load(location.href +" .version-filter>*", "");
                }
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});

$(document).on('submit', '#editVersionForm', function(e) {
    e.preventDefault();
    var formdata = request($(this).serialize());
    Swal.fire({type: 'info',title: 'Updating Version',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/User.php?action=editVersion',type:'POST',cache: false,dataType:'JSON',
            data:formdata,
            success: function(response){
                Swal.close();
                if ('error' in response) {
                    $.each(response.error, function(index, msg) { toastr.error(msg,'Error Notice!'); });
                } else {
                    toastr.success(response.success,'Success!');
                    $('#editVersionModal').modal('hide');
                    $('.version-filter').load(location.href +" .version-filter>*", "");
                }
            }, error: function(){
                Swal.fire('Failed to process request', 'Please try again', 'warning');
            }
        });
    },});
});
/*=========================================================================================================================================================================
                                                                    FUNCTIONS
===============================================================================================================================================================================*/

function delItems(tbl, data, value, qn, img, clas){
    if(img != false){
        imgFile = img;
    }else{
        imgFile = '';
    }
    Swal.fire({
      title: "Do you want to delete this "+qn+"?",
      type: "question",
      showCancelButton: true,
      confirmButtonText: "Yes, Delete it!"
    }).then((result) => {
      if (result.value) {
        Swal.fire({type: 'info',title: 'Deleting '+qn,allowOutsideClick: false,html: '<hr>Please wait while the process completes',onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    type: 'POST',data: { 'tbl': tbl, 'data': data, 'value': value, 'img': imgFile},dataType: 'JSON',url: site.url+'/assets/config/lib.php?action=del',
                    success: function(response){
                        if('success' in response){
                            Swal.fire(response.success, response.msg, 'success');
                            $(clas).load(location.href + " "+clas+ ">*", "");
                        }else{
                            Swal.fire(response.error, response.msg, 'error');
                        }
                    }, error: function(){
                        Swal.fire('Failed to process request', 'Please try again', 'warning');
                    }
                });
            },
            });
      } else if (result.isDenied) {
        Swal.fire("Changes are not saved", "", "info");
      }
    });
}

});
function update(tbl, id, id_value, data, value, qn, clas) {
    swal({
      title: "Do you want to "+qn+"?",
      type: "question",
      showCancelButton: true,
      confirmButtonText: "Yes, Update it!"
    }).then((result) => {
      if (result.value) {
        Swal.fire({type: 'info',title: 'Updating Request ',allowOutsideClick: false,html: '<hr>Please wait while the process completes',onBeforeOpen: () => {
                Swal.showLoading();
                $.ajax({
                    url: site.url+'/assets/php/User.php?action=update',
                    type: 'POST',dataType: 'JSON', data: {tbl, data, value, id, id_value,"csrf_token":document.querySelector('meta[name="csrf_token"]').getAttribute('content')},
                    success: function(response){
                            setTimeout(function () {
                                Swal.close();
                                if (response.status == 'success') {
                                    toastr.success('Update has been executed successfully','Update Executed Successfully!');
                                    $(clas).load(location.href +" "+ clas +">*", "");
                                } else if(response.status == 'error') {
                                    toastr.error('Please try again','Error Notice!');
                                }
                            }, 1000);
                    }, error: function(){
                        Swal.fire('Failed to process request', 'Please try again', 'warning');
                    }
                });
            },
            });
      } else if (result.isDenied) {
        Swal.fire("Changes are not saved", "", "info");
      }
    });
}

function update3(tbl, id, id_value, data, value, data2, value2, data3, value3, qn, clas) {
    Swal.fire({
      title: "Do you want to "+qn+"?",
      type: "question",
      showCancelButton: true,
      confirmButtonText: "Yes, Update it!"
    }).then((result) => {
        if (result.value) {
            Swal.fire({type: 'info',title: 'Updating Request ',allowOutsideClick: false,html: '<hr>Please wait while the process completes',onBeforeOpen: () => {
                    Swal.showLoading();
                    $.ajax({
                    type: 'POST',dataType: 'JSON',data: {tbl, data, value, data2, value2, data3, value3, id, id_value},cache: false,url: site.url+'/assets/config/lib.php?action=update3',
                    success: function (response) {
                        if ('success' in response) {
                            Swal.fire(response.success, response.msg, 'success');
                            $(clas).load(location.href +" "+ clas +">*", "");
                        } else {
                           Swal.fire(response.error, response.msg, 'error');
                        }
                    }
                });
            },
            });
        } else if (result.isDenied) {
        Swal.fire("Changes are not saved", "", "info");
        }
    });
}

function searchShop(search){
    var s = search.replace(" ","_");
    window.location.href = site.url+'/shop-lists/'+s;
}

/*=========================================================================================================================================================================
                                                                   APP SETTINGS PAGE FUNCTIONS
===============================================================================================================================================================================*/

// Settings page initialization
$(document).ready(function() {
    // Check if we're on the settings page
    if (window.location.pathname.includes('settings.php')) {
        // Load current settings
        loadSettings();
        loadSystemInfo();
        
        // Handle form submissions
        $('#generalSettings').on('submit', function(e) {
            e.preventDefault();
            saveSettings('general', $(this).serialize());
        });
        
        $('#businessSettings').on('submit', function(e) {
            e.preventDefault();
            saveSettings('business', $(this).serialize());
        });
        
        $('#emailSettings').on('submit', function(e) {
            e.preventDefault();
            saveSettings('email', $(this).serialize());
        });
        
        $('#securitySettings').on('submit', function(e) {
            e.preventDefault();
            saveSettings('security', $(this).serialize());
        });
        
        $('#maintenanceSettings').on('submit', function(e) {
            e.preventDefault();
            saveSettings('maintenance', $(this).serialize());
        });
        
        // Handle maintenance actions
        $('#clearLogs').on('click', function() {
            if(confirm('Are you sure you want to clear all logs? This action cannot be undone.')) {
                clearLogs();
            }
        });
        
        $('#createBackup').on('click', function() {
            createBackup();
        });
        
        $('#initDefaults').on('click', function() {
            if(confirm('Are you sure you want to initialize default settings? This will overwrite existing settings.')) {
                initDefaults();
            }
        });
        
        $('#refreshSystemInfo').on('click', function() {
            loadSystemInfo();
        });
    }
});

function loadSettings() {
    // Load settings from server
    $.ajax({
        url: site.url + '/assets/php/App-Settings.php',
        type: 'GET',
        data: { action: 'load' },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                // Populate forms with loaded data
                populateForm('generalSettings', response.data.general);
                populateForm('businessSettings', response.data.business);
                populateForm('emailSettings', response.data.email);
                populateForm('securitySettings', response.data.security);
                populateForm('maintenanceSettings', response.data.maintenance);
            }
        },
        error: function() {
        }
    });
}

function saveSettings(type, data) {
    $.ajax({
        url: site.url + '/assets/php/App-Settings.php',
        type: 'POST',
        data: {
            action: 'save',
            type: type,
            data: data
        },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                showSettingsAlert('success', 'Settings saved successfully!');
            } else {
                showSettingsAlert('error', 'Error saving settings: ' + response.message);
            }
        },
        error: function() {
            showSettingsAlert('error', 'Error saving settings');
        }
    });
}

function populateForm(formId, data) {
    if(data) {
        $.each(data, function(key, value) {
            $('#' + formId + ' [name="' + key + '"]').val(value);
        });
    }
}

function clearLogs() {
    $.ajax({
        url: site.url + '/assets/php/App-Settings.php',
        type: 'POST',
        data: { action: 'clear_logs' },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                showSettingsAlert('success', 'Logs cleared successfully!');
            } else {
                showSettingsAlert('error', 'Error clearing logs: ' + response.message);
            }
        },
        error: function() {
            showSettingsAlert('error', 'Error clearing logs');
        }
    });
}

function createBackup() {
    $.ajax({
        url: site.url + '/assets/php/App-Settings.php',
        type: 'POST',
        data: { action: 'create_backup' },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                showSettingsAlert('success', 'Backup created successfully!');
            } else {
                showSettingsAlert('error', 'Error creating backup: ' + response.message);
            }
        },
        error: function() {
            showSettingsAlert('error', 'Error creating backup');
        }
    });
}

function initDefaults() {
    $.ajax({
        url: site.url + '/assets/php/App-Settings.php',
        type: 'POST',
        data: { action: 'init_defaults' },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                showSettingsAlert('success', 'Default settings initialized successfully!');
                loadSettings(); // Reload settings
            } else {
                showSettingsAlert('error', 'Error initializing defaults: ' + response.message);
            }
        },
        error: function() {
            showSettingsAlert('error', 'Error initializing defaults');
        }
    });
}

function loadSystemInfo() {
    $.ajax({
        url: site.url + '/assets/php/App-Settings.php',
        type: 'GET',
        data: { action: 'system_info' },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                displaySystemInfo(response.data);
            } else {
                $('#systemInfo').html('<div class="col-lg-12"><p class="text-danger">Error loading system information</p></div>');
            }
        },
        error: function() {
            $('#systemInfo').html('<div class="col-lg-12"><p class="text-danger">Error loading system information</p></div>');
        }
    });
}

function displaySystemInfo(info) {
    var html = '<div class="col-lg-6">' +
               '<h5>Server Information</h5>' +
               '<p><strong>PHP Version:</strong> ' + info.php_version + '</p>' +
               '<p><strong>Server Software:</strong> ' + info.server_software + '</p>' +
               '<p><strong>Database Version:</strong> ' + info.database_version + '</p>' +
               '<p><strong>Memory Limit:</strong> ' + info.memory_limit + '</p>' +
               '</div>' +
               '<div class="col-lg-6">' +
               '<h5>System Resources</h5>' +
               '<p><strong>Free Disk Space:</strong> ' + formatBytes(info.disk_space) + '</p>' +
               '<p><strong>Max Execution Time:</strong> ' + info.max_execution_time + ' seconds</p>' +
               '<p><strong>Upload Max Filesize:</strong> ' + info.upload_max_filesize + '</p>' +
               '<p><strong>Post Max Size:</strong> ' + info.post_max_size + '</p>' +
               '</div>';
    
    $('#systemInfo').html(html);
}

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
    
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

function showSettingsAlert(type, message) {
    var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    var alertHtml = '<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                    message +
                    '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>';
    
    $('.content').prepend(alertHtml);
    
    // Auto-hide after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}

/*=========================================================================================================================================================================
                                                                   BULK EMAIL & EXPORT FUNCTIONS
===============================================================================================================================================================================*/

// Bulk Email & Export page initialization
$(document).ready(function() {
    // Check if we're on the bulk-email page
    if ($('#bulkEmailForm').length || $('#exportForm').length) {
        // Get counts from data attributes or global variables
        var counts = {
            'all': parseInt($('#bulkEmailForm').data('count-all') || $('#exportForm').data('count-all') || 0),
            'business': parseInt($('#bulkEmailForm').data('count-business') || $('#exportForm').data('count-business') || 0),
            'user': parseInt($('#bulkEmailForm').data('count-user') || $('#exportForm').data('count-user') || 0),
            'marketer': parseInt($('#bulkEmailForm').data('count-marketer') || $('#exportForm').data('count-marketer') || 0)
        };
        
        // Fallback: try to get from hidden inputs or elements
        if (counts.all === 0) {
            var allCountEl = $('#total_all_count');
            var businessCountEl = $('#total_business_count');
            var userCountEl = $('#total_users_count');
            var marketerCountEl = $('#total_marketers_count');
            
            if (allCountEl.length) counts.all = parseInt(allCountEl.text()) || parseInt(allCountEl.val()) || 0;
            if (businessCountEl.length) counts.business = parseInt(businessCountEl.text()) || parseInt(businessCountEl.val()) || 0;
            if (userCountEl.length) counts.user = parseInt(userCountEl.text()) || parseInt(userCountEl.val()) || 0;
            if (marketerCountEl.length) counts.marketer = parseInt(marketerCountEl.text()) || parseInt(marketerCountEl.val()) || 0;
        }

        // Update recipient count when filter changes
        $('#filter_type').on('change', function() {
            var filter = $(this).val();
            var count = counts[filter] || 0;
            $('#countText').text(count + ' users will receive this email');
        });

        // Handle bulk email form submission
        $('#bulkEmailForm').on('submit', function(e) {
            e.preventDefault();
            
            var formData = {
                filter_type: $('#filter_type').val(),
                email_subject: $('#email_subject').val(),
                email_message: $('#email_message').val(),
                csrf_token: $('meta[name="csrf_token"]').attr('content'),
                action: 'sendBulkEmail'
            };

            if (!confirm('Are you sure you want to send this email to ' + (counts[$('#filter_type').val()] || 0) + ' users?')) {
                return;
            }

            Swal.fire({
                type: 'info',
                title: 'Sending Emails',
                allowOutsideClick: false,
                html: '<hr>Please wait while emails are being sent...',
                onBeforeOpen: () => {
                    Swal.showLoading();
                    $.ajax({
                        url: site.url+'/assets/php/User.php?action=sendBulkEmail',
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            setTimeout(function() {
                                Swal.close();
                                if (response.status === 'success') {
                                    Swal.fire({
                                        type: 'success',
                                        title: 'Success!',
                                        text: response.msg,
                                        confirmButtonText: 'OK'
                                    }).then(function() {
                                        $('#bulkEmailForm')[0].reset();
                                        var defaultCount = counts['all'] || 0;
                                        $('#countText').text(defaultCount + ' users will receive this email');
                                    });
                                } else {
                                    Swal.fire({
                                        type: 'error',
                                        title: 'Error!',
                                        text: response.msg || response.error || 'Failed to send emails',
                                        confirmButtonText: 'OK'
                                    });
                                }
                            }, 500);
                        },
                        error: function(xhr, status, error) {
                            Swal.close();
                            Swal.fire({
                                type: 'error',
                                title: 'Error!',
                                text: 'An error occurred while sending emails',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                },
            });
        });

        // Handle export form submission
        $('#exportForm').on('submit', function(e) {
            e.preventDefault();
            
            var filter = $('#export_filter').val();
            var format = $('#export_format').val();
            
            // Create form and submit to download
            var form = $('<form>', {
                'method': 'POST',
                'action': site.url+'/assets/php/User.php?action=exportUsers',
                'target': '_blank'
            });
            
            form.append($('<input>', {
                'type': 'hidden',
                'name': 'export_filter',
                'value': filter
            }));
            
            form.append($('<input>', {
                'type': 'hidden',
                'name': 'export_format',
                'value': format
            }));
            
            form.append($('<input>', {
                'type': 'hidden',
                'name': 'csrf_token',
                'value': $('meta[name="csrf_token"]').attr('content')
            }));
            
            $('body').append(form);
            form.submit();
            form.remove();
            
            Swal.fire({
                type: 'info',
                title: 'Exporting...',
                text: 'Your download should start shortly',
                timer: 2000,
                showConfirmButton: false
            });
        });
    }
});

// Preview Email Function (global)
function previewEmail() {
    var subject = $('#email_subject').val();
    var message = $('#email_message').val();
    
    if (!subject || !message) {
        Swal.fire({
            type: 'warning',
            title: 'Warning!',
            text: 'Please fill in both subject and message',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    var previewMsg = message.replace(/{first_name}/g, 'John').replace(/{last_name}/g, 'Doe').replace(/{email}/g, 'john.doe@example.com');
    
    Swal.fire({
        type: 'info',
        title: subject,
        html: '<div style="text-align: left; max-height: 400px; overflow-y: auto;">' + previewMsg + '</div>',
        width: '80%',
        confirmButtonText: 'Close'
    });
}

/*=========================================================================================================================================================================
                                                                   SUBSCRIPTION PLANS FUNCTIONS
===============================================================================================================================================================================*/

// Handle Create Plan Form
$(document).on('submit', '#create-plan-form', function(e) {
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Creating Plan',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php',
            type: 'POST',
            dataType: 'JSON',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            data: formdata,
            success: function(response){
                setTimeout(function () {
                    Swal.close();
                    if (response.status == 'success') {
                        toastr.success('Plan created successfully','Success!');
                        $('#create-plan-form')[0].reset();
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else if(response.status == 'error') {
                        toastr.error(response.message || 'Failed to create plan','Error Notice!');
                    }
                }, 500);
            },
            error: function(xhr, status, error){
                Swal.close();
                toastr.error('Failed to create plan. Please try again.','Error Notice!');
            }
        });
    },});
});

// Handle Edit Plan Form
$(document).on('submit', '#edit-plan-form', function(e) {
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Updating Plan',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php',
            type: 'POST',
            dataType: 'JSON',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            data: formdata,
            success: function(response){
                setTimeout(function () {
                    Swal.close();
                    if (response.status == 'success') {
                        toastr.success('Plan updated successfully','Success!');
                        $('#editPlanModal').modal('hide');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else if(response.status == 'error') {
                        toastr.error(response.message || 'Failed to update plan','Error Notice!');
                    }
                }, 500);
            },
            error: function(xhr, status, error){
                Swal.close();
                toastr.error('Failed to update plan. Please try again.','Error Notice!');
            }
        });
    },});
});

// Handle Create Discount Form
$(document).on('submit', '#add-discount-form', function(e) {
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Creating Discount',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php',
            type: 'POST',
            dataType: 'JSON',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            data: formdata,
            success: function(response){
                setTimeout(function () {
                    Swal.close();
                    if (response.status == 'success') {
                        toastr.success('Discount created successfully','Success!');
                        $('#add-discount-form')[0].reset();
                        // Reload discounts
                        var planId = $('#add-discount-plan-id').val();
                        if(planId) {
                            manageDiscounts(planId);
                        }
                    } else if(response.status == 'error') {
                        toastr.error(response.message || 'Failed to create discount','Error Notice!');
                    }
                }, 500);
            },
            error: function(xhr, status, error){
                Swal.close();
                toastr.error('Failed to create discount. Please try again.','Error Notice!');
            }
        });
    },});
});

// Handle Edit Discount Form
$(document).on('submit', '#edit-discount-form', function(e) {
    e.preventDefault();
    Swal.fire({type: 'info',title: 'Updating Discount',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        var formdata = request($(this).serialize());
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php',
            type: 'POST',
            dataType: 'JSON',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            data: formdata,
            success: function(response){
                setTimeout(function () {
                    Swal.close();
                    if (response.status == 'success') {
                        toastr.success('Discount updated successfully','Success!');
                        $('#editDiscountModal').modal('hide');
                        // Reload discounts
                        var planId = $('#add-discount-plan-id').val();
                        if(planId) {
                            manageDiscounts(planId);
                        }
                    } else if(response.status == 'error') {
                        toastr.error(response.message || 'Failed to update discount','Error Notice!');
                    }
                }, 500);
            },
            error: function(xhr, status, error){
                Swal.close();
                toastr.error('Failed to update discount. Please try again.','Error Notice!');
            }
        });
    },});
});

// Edit Plan Function - moved below to handle unlimited values

// Manage Discounts Function
function manageDiscounts(planId) {
    // Set plan ID for add discount form
    $('#add-discount-plan-id').val(planId);
    
    Swal.fire({type: 'info',title: 'Loading Discounts',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        
        // Get plan name
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php?action=get_plan&plan_id=' + planId,
            type: 'GET',
            dataType: 'JSON',
            success: function(data){
                if(data.error === false && data.plan) {
                    $('#discount-plan-name').text(data.plan.plan_name);
                }
            }
        });
        
        // Load discounts for this plan
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php?action=get_discounts&plan_id=' + planId,
            type: 'GET',
            dataType: 'JSON',
            success: function(data){
                setTimeout(function () {
                    Swal.close();
                    var content = '';
                    if(data.error === false && data.discounts && data.discounts.length > 0) {
                        content = '<div class="table-responsive"><table class="table table-bordered table-striped">';
                        content += '<thead><tr><th>Duration (Months)</th><th>Discount %</th><th>Discounted Price</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
                        
                        $.each(data.discounts, function(index, discount) {
                            content += '<tr>';
                            content += '<td>' + discount.duration_months + '</td>';
                            content += '<td>' + discount.discount_percentage + '%</td>';
                            content += '<td>₦' + parseFloat(discount.discounted_price).toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>';
                            content += '<td>' + (discount.status == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>') + '</td>';
                            content += '<td>';
                            content += '<button type="button" class="btn btn-sm btn-info" onclick="editDiscount(\'' + discount.discount_id + '\', ' + discount.duration_months + ', ' + discount.discount_percentage + ', ' + discount.discounted_price + ', ' + discount.status + ')">Edit</button> ';
                            content += '<button type="button" class="btn btn-sm btn-danger" onclick="deleteDiscount(\'' + discount.discount_id + '\', \'' + discount.duration_months + ' months\')">Delete</button>';
                            content += '</td>';
                            content += '</tr>';
                        });
                        
                        content += '</tbody></table></div>';
                    } else {
                        content = '<p class="text-center">No discounts found for this plan. Add one below.</p>';
                    }
                    
                    $('#discounts-content').html(content);
                    $('#discountsModal').modal('show');
                }, 500);
            },
            error: function(){
                Swal.close();
                $('#discounts-content').html('<p class="text-danger">Error loading discounts. Please try again.</p>');
                $('#discountsModal').modal('show');
            }
        });
    },});
}

// Edit Discount Function
function editDiscount(discountId, durationMonths, discountPercentage, discountedPrice, status) {
    $('#edit_discount_id').val(discountId);
    $('#edit_duration_months').val(durationMonths);
    $('#edit_discount_percentage').val(discountPercentage);
    $('#edit_discounted_price').val(discountedPrice);
    $('#edit_discount_status').val(status);
    $('#editDiscountModal').modal('show');
}

// Delete Discount Function
function deleteDiscount(discountId, discountLabel) {
    Swal.fire({
        type: 'warning',
        title: 'Delete Discount',
        text: 'Are you sure you want to delete the discount for ' + discountLabel + '?',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.value) {
            Swal.fire({
                type: 'info',
                title: 'Deleting Discount',
                allowOutsideClick: false,
                html: '<hr>please wait...',
                onBeforeOpen: () => {
                    Swal.showLoading();
                    var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
                    var csrfToken = csrfMetaTag ? csrfMetaTag.getAttribute('content') : '';
                    var formdata = 'action=delete-discount&discount_id=' + encodeURIComponent(discountId) + '&csrf_token=' + encodeURIComponent(csrfToken);
                    
                    $.ajax({
                        url: site.url+'/assets/php/SubscriptionPlans.php',
                        type: 'POST',
                        dataType: 'JSON',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        data: formdata,
                        success: function(response){
                            setTimeout(function () {
                                Swal.close();
                                if (response.status == 'success') {
                                    toastr.success('Discount deleted successfully','Success!');
                                    // Reload discounts
                                    var planId = $('#add-discount-plan-id').val();
                                    if(planId) {
                                        manageDiscounts(planId);
                                    }
                                } else if(response.status == 'error') {
                                    toastr.error(response.message || 'Failed to delete discount','Error Notice!');
                                }
                            }, 500);
                        },
                        error: function(xhr, status, error){
                            Swal.close();
                            toastr.error('Failed to delete discount. Please try again.','Error Notice!');
                        }
                    });
                }
            });
        }
    });
}

// Calculate Discount Price Function
function calculateDiscountPrice() {
    var planId = $('#add-discount-plan-id').val();
    var durationMonths = parseFloat($('#add_duration_months').val()) || 0;
    var discountPercentage = parseFloat($('#add_discount_percentage').val()) || 0;
    
    if(!planId || durationMonths <= 0) {
        return; // Don't show error if fields are empty, just return
    }
    
    if(discountPercentage <= 0) {
        // If no discount, just show original price
        discountPercentage = 0;
    }
    
    // Get plan monthly price
    $.ajax({
        url: site.url+'/subscription-plans?action=get_plan&plan_id=' + planId,
        type: 'GET',
        dataType: 'JSON',
        success: function(data){
            if(data.error === false && data.plan) {
                var monthlyPrice = parseFloat(data.plan.monthly_price) || 0;
                var originalPrice = monthlyPrice * durationMonths;
                var discountAmount = originalPrice * (discountPercentage / 100);
                var discountedPrice = originalPrice - discountAmount;
                
                $('#add_discounted_price').val(discountedPrice.toFixed(2));
            }
        },
        error: function(){
            // Error calculating price - silently fail
        }
    });
}

// Plan Reordering Functions
var planOrderChanged = false;

// Move plan up
$(document).on('click', '.move-up-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var $row = $(this).closest('tr');
    var $prevRow = $row.prev('tr');
    
    if($prevRow.length > 0 && !$(this).prop('disabled')) {
        $row.insertBefore($prevRow);
        updateMoveButtons();
        planOrderChanged = true;
        $('#save-order-btn').show();
    }
});

// Move plan down
$(document).on('click', '.move-down-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var $row = $(this).closest('tr');
    var $nextRow = $row.next('tr');
    
    if($nextRow.length > 0 && !$(this).prop('disabled')) {
        $row.insertAfter($nextRow);
        updateMoveButtons();
        planOrderChanged = true;
        $('#save-order-btn').show();
    }
});

// Update move buttons state
function updateMoveButtons() {
    var $rows = $('#plans-table-body tr');
    $rows.each(function(index) {
        var $upBtn = $(this).find('.move-up-btn');
        var $downBtn = $(this).find('.move-down-btn');
        
        if(index === 0) {
            $upBtn.prop('disabled', true).addClass('disabled');
        } else {
            $upBtn.prop('disabled', false).removeClass('disabled');
        }
        
        if(index === $rows.length - 1) {
            $downBtn.prop('disabled', true).addClass('disabled');
        } else {
            $downBtn.prop('disabled', false).removeClass('disabled');
        }
    });
}

// Save plan order
$(document).on('click', '#save-order-btn', function(e) {
    e.preventDefault();
    
    if(!planOrderChanged) {
        toastr.info('No changes to save', 'Info');
        return;
    }
    
    var planOrders = {};
    $('#plans-table-body tr').each(function(index) {
        var planId = $(this).data('plan-id');
        if(planId) {
            planOrders[planId] = index + 1;
        }
    });
    
    Swal.fire({
        type: 'info',
        title: 'Saving Order',
        allowOutsideClick: false,
        html: '<hr>please wait...',
        onBeforeOpen: () => {
            Swal.showLoading();
            
            var formData = 'action=update-order&plan_orders=' + encodeURIComponent(JSON.stringify(planOrders));
            formData = request(formData);
            
            $.ajax({
                url: site.url+'/assets/php/SubscriptionPlans.php',
                type: 'POST',
                dataType: 'JSON',
                data: formData,
                success: function(response){
                    setTimeout(function () {
                        Swal.close();
                        if (response.status == 'success') {
                            toastr.success('Plan order saved successfully','Success!');
                            planOrderChanged = false;
                            $('#save-order-btn').hide();
                            
                            // Update data-display-order attributes
                            $('#plans-table-body tr').each(function(index) {
                                $(this).attr('data-display-order', index + 1);
                            });
                            
                            // Reload page after a short delay to reflect changes
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else if(response.status == 'error') {
                            toastr.error(response.message || 'Failed to save plan order','Error Notice!');
                        }
                    }, 500);
                },
                error: function(xhr, status, error){
                    Swal.close();
                    toastr.error('Failed to save plan order. Please try again.','Error Notice!');
                }
            });
        },
    });
});

// Unlimited checkboxes handlers for create form
$(document).on('change', '#unlimited_businesses', function() {
    if($(this).is(':checked')) {
        $('#num_businesses').val(999999).prop('readonly', true);
    } else {
        $('#num_businesses').val(1).prop('readonly', false);
    }
});

$(document).on('change', '#unlimited_shops', function() {
    if($(this).is(':checked')) {
        $('#num_shops').val(999999).prop('readonly', true);
    } else {
        $('#num_shops').val(1).prop('readonly', false);
    }
});

$(document).on('change', '#unlimited_products', function() {
    if($(this).is(':checked')) {
        $('#max_products').val(999999).prop('readonly', true);
    } else {
        $('#max_products').val(10).prop('readonly', false);
    }
});

// Unlimited checkboxes handlers for edit form
$(document).on('change', '#edit_unlimited_businesses', function() {
    if($(this).is(':checked')) {
        $('#edit_num_businesses').val(999999).prop('readonly', true);
    } else {
        $('#edit_num_businesses').prop('readonly', false);
    }
});

$(document).on('change', '#edit_unlimited_shops', function() {
    if($(this).is(':checked')) {
        $('#edit_num_shops').val(999999).prop('readonly', true);
    } else {
        $('#edit_num_shops').prop('readonly', false);
    }
});

$(document).on('change', '#edit_unlimited_products', function() {
    if($(this).is(':checked')) {
        $('#edit_max_products').val(999999).prop('readonly', true);
    } else {
        $('#edit_max_products').prop('readonly', false);
    }
});

// Contact support pricing checkbox handler
$(document).on('change', '#contact_support_pricing, #edit_contact_support_pricing', function() {
    var $priceInput = $(this).closest('.input-group').find('input[type="number"]');
    if($(this).is(':checked')) {
        $priceInput.val(0).prop('readonly', true);
    } else {
        $priceInput.prop('readonly', false);
    }
});

// Update edit form when loading plan data
function editPlan(planId) {
    Swal.fire({type: 'info',title: 'Loading Plan Data',allowOutsideClick: false,html: '<hr>please wait...',onBeforeOpen: () => {
        Swal.showLoading();
        $.ajax({
            url: site.url+'/assets/php/SubscriptionPlans.php?action=get_plan&plan_id=' + planId,
            type: 'GET',
            dataType: 'JSON',
            success: function(data){
                setTimeout(function () {
                    Swal.close();
                    if(data.error === false && data.plan) {
                        $('#edit_plan_id').val(data.plan.plan_id);
                        $('#edit_plan_name').val(data.plan.plan_name);
                        $('#edit_monthly_price').val(data.plan.monthly_price);
                        
                        // Handle contact support pricing
                        if(data.plan.contact_support_pricing == 1) {
                            $('#edit_contact_support_pricing').prop('checked', true);
                            $('#edit_monthly_price').prop('readonly', true);
                        } else {
                            $('#edit_contact_support_pricing').prop('checked', false);
                            $('#edit_monthly_price').prop('readonly', false);
                        }
                        
                        // Handle unlimited values
                        var numBusinesses = parseInt(data.plan.num_businesses);
                        var numShops = parseInt(data.plan.num_shops);
                        var maxProducts = parseInt(data.plan.max_products);
                        
                        if(numBusinesses == 999999) {
                            $('#edit_num_businesses').val(999999).prop('readonly', true);
                            $('#edit_unlimited_businesses').prop('checked', true);
                        } else {
                            $('#edit_num_businesses').val(numBusinesses).prop('readonly', false);
                            $('#edit_unlimited_businesses').prop('checked', false);
                        }
                        
                        if(numShops == 999999) {
                            $('#edit_num_shops').val(999999).prop('readonly', true);
                            $('#edit_unlimited_shops').prop('checked', true);
                        } else {
                            $('#edit_num_shops').val(numShops).prop('readonly', false);
                            $('#edit_unlimited_shops').prop('checked', false);
                        }
                        
                        if(maxProducts == 999999) {
                            $('#edit_max_products').val(999999).prop('readonly', true);
                            $('#edit_unlimited_products').prop('checked', true);
                        } else {
                            $('#edit_max_products').val(maxProducts).prop('readonly', false);
                            $('#edit_unlimited_products').prop('checked', false);
                        }
                        
                        $('#edit_unpublish_access').val(data.plan.unpublish_access);
                        $('#edit_video_upload').val(data.plan.video_upload);
                        $('#edit_status').val(data.plan.status);
                        $('#editPlanModal').modal('show');
                    } else {
                        toastr.error('Plan not found','Error Notice!');
                    }
                }, 500);
            },
            error: function(){
                Swal.close();
                toastr.error('Error loading plan data','Error Notice!');
            }
        });
    },});
}

// Initialize move buttons on page load
$(document).ready(function() {
    updateMoveButtons();
});

/*=========================================================================================================================================================================
                                                                   USER SUBSCRIPTIONS FUNCTIONS
===============================================================================================================================================================================*/

// User Subscriptions page initialization
$(document).ready(function() {
    // Check if we're on the user-subscriptions page
    if ($('#addSubscriptionModal').length) {
        var userSearchTimeout;
        var csrfToken = $('meta[name="csrf_token"]').attr('content');
        var subscriptionPlansUrl = site.url + '/assets/php/SubscriptionPlans.php';
        
        // User search functionality
        $('#user_search').on('input', function() {
            var searchTerm = $(this).val().trim();
            
            clearTimeout(userSearchTimeout);
            
            if(searchTerm.length < 2) {
                $('#user_search_results').hide().empty();
                $('#selected_user_id').val('');
                $('#selected_user_info').hide();
                return;
            }
            
            userSearchTimeout = setTimeout(function() {
                $.ajax({
                    url: subscriptionPlansUrl,
                    method: 'GET',
                    data: {
                        action: 'search_users',
                        search: searchTerm
                    },
                    dataType: 'json',
                    success: function(response) {
                        if(response.error === false && response.users.length > 0) {
                            var html = '';
                            response.users.forEach(function(user) {
                                var statusBadge = user.account_status == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>';
                                html += '<a href="#" class="list-group-item list-group-item-action user-result-item" data-user-id="' + user.unique_id + '" data-user-name="' + user.first_name + ' ' + user.last_name + '" data-user-email="' + user.email + '">';
                                html += '<strong>' + user.first_name + ' ' + user.last_name + '</strong> ' + statusBadge + '<br>';
                                html += '<small class="text-muted">' + user.email + ' | ' + user.unique_id + '</small>';
                                html += '</a>';
                            });
                            $('#user_search_results').html(html).show();
                        } else {
                            $('#user_search_results').html('<div class="list-group-item">No users found</div>').show();
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#user_search_results').html('<div class="list-group-item text-danger">Error searching users</div>').show();
                    }
                });
            }, 300);
        });
        
        // Handle user selection
        $(document).on('click', '.user-result-item', function(e) {
            e.preventDefault();
            var userId = $(this).data('user-id');
            var userName = $(this).data('user-name');
            var userEmail = $(this).data('user-email');
            
            $('#selected_user_id').val(userId);
            $('#selected_user_name').text(userName);
            $('#selected_user_email').text(userEmail);
            $('#selected_user_info').show();
            $('#user_search').val(userName + ' (' + userEmail + ')');
            $('#user_search_results').hide();
            updateSubscriptionSummary();
        });
        
        // Update subscription summary when plan or duration changes
        $('#subscription_plan, #subscription_duration').on('change', function() {
            updateSubscriptionSummary();
        });
        
        function updateSubscriptionSummary() {
            var planId = $('#subscription_plan').val();
            var duration = parseInt($('#subscription_duration').val()) || 0;
            
            if(planId && duration > 0) {
                var planText = $('#subscription_plan option:selected').text();
                var summary = 'Plan: ' + planText + '<br>';
                summary += 'Duration: ' + duration + ' month(s)';
                $('#summary_text').html(summary);
                $('#subscription_summary').show();
            } else {
                $('#subscription_summary').hide();
            }
        }
        
        // Handle form submission
        $('#submitSubscriptionBtn').on('click', function() {
            var userId = $('#selected_user_id').val();
            var planId = $('#subscription_plan').val();
            var duration = $('#subscription_duration').val();
            
            if(!userId) {
                Swal.fire({
                    type: 'warning',
                    title: 'User Required',
                    text: 'Please select a user',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            if(!planId) {
                Swal.fire({
                    type: 'warning',
                    title: 'Plan Required',
                    text: 'Please select a subscription plan',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            if(!duration || duration < 1) {
                Swal.fire({
                    type: 'warning',
                    title: 'Invalid Duration',
                    text: 'Please enter a valid duration (at least 1 month)',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            // Show loading
            Swal.fire({
                type: 'info',
                title: 'Creating Subscription',
                allowOutsideClick: false,
                html: '<hr>Please wait while the subscription is being created...',
                onBeforeOpen: () => {
                    Swal.showLoading();
                    $('#submitSubscriptionBtn').prop('disabled', true);
                    
                    $.ajax({
                        url: subscriptionPlansUrl,
                        method: 'POST',
                        data: {
                            action: 'create-user-subscription',
                            user_id: userId,
                            plan_id: planId,
                            duration_months: duration,
                            csrf_token: csrfToken
                        },
                        dataType: 'json',
                        success: function(response) {
                            setTimeout(function() {
                                Swal.close();
                                if(response.status === 'success') {
                                    Swal.fire({
                                        type: 'success',
                                        title: 'Success!',
                                        text: response.message || 'Subscription created successfully!',
                                        confirmButtonText: 'OK'
                                    }).then(function() {
                                        $('#addSubscriptionModal').modal('hide');
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire({
                                        type: 'error',
                                        title: 'Error!',
                                        text: response.message || 'An error occurred while creating the subscription',
                                        confirmButtonText: 'OK'
                                    });
                                    $('#submitSubscriptionBtn').prop('disabled', false).text('Create Subscription');
                                }
                            }, 500);
                        },
                        error: function(xhr, status, error) {
                            Swal.close();
                            var errorMsg = 'An error occurred while creating the subscription';
                            if(xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                type: 'error',
                                title: 'Error!',
                                text: errorMsg,
                                confirmButtonText: 'OK'
                            });
                            $('#submitSubscriptionBtn').prop('disabled', false).text('Create Subscription');
                        }
                    });
                }
            });
        });
        
        // Reset form when modal is closed
        $('#addSubscriptionModal').on('hidden.bs.modal', function() {
            $('#addSubscriptionForm')[0].reset();
            $('#selected_user_id').val('');
            $('#selected_user_info').hide();
            $('#user_search_results').hide().empty();
            $('#subscription_summary').hide();
            $('#submitSubscriptionBtn').prop('disabled', false).text('Create Subscription');
        });
    }
});

/*=========================================================================================================================================================================
                                                                   ADVERT MANAGEMENT FUNCTIONS
===============================================================================================================================================================================*/

// Advert Management Variables
var adverts = [];
var editingUniqueId = null;

// Initialize Advert Management Page
$(document).ready(function() {
    // Check if we're on the advert management page
    if ($('#advert-form').length) {
        loadAdverts();
        
        // Handle action type change
        $('#action-type').on('change', function(){
            updateActionValueLabel();
        });
        
        // Handle image preview (no upload until form submission)
        $('#advert-image').on('change', function(){
            previewImage();
        });
        
        // Handle save order
        $('#save-advert-order-btn').on('click', function(){
            saveOrder();
        });
    }
});

// Update action value label based on action type
function updateActionValueLabel(){
    const actionType = $('#action-type').val();
    const label = $('#action-value-label');
    const hint = $('#action-value-hint');
    const input = $('#action-value');
    
    if(actionType === 'url'){
        label.text('Action Value (URL) *');
        hint.text('Enter full URL starting with http:// or https://');
        input.attr('placeholder', 'https://example.com');
    } else if(actionType === 'product'){
        label.text('Action Value (Product Slug) *');
        hint.text('Enter product slug (e.g., product-name-slug)');
        input.attr('placeholder', 'product-name-slug');
    } else if(actionType === 'business'){
        label.text('Action Value (Business Slug) *');
        hint.text('Enter business slug (e.g., business-name-slug)');
        input.attr('placeholder', 'business-name-slug');
    }
}

// Preview image without uploading
function previewImage(){
    const fileInput = $('#advert-image')[0];
    if(!fileInput.files || !fileInput.files[0]){
        $('#image-preview').hide();
        $('#advert-image-url').val('');
        return;
    }
    
    const file = fileInput.files[0];
    const reader = new FileReader();
    
    reader.onload = function(e) {
        $('#preview-img').attr('src', e.target.result);
        $('#image-preview').show();
    };
    
    reader.readAsDataURL(file);
}

// Upload image (called during form submission)
function uploadImage(callback){
    const fileInput = $('#advert-image')[0];
    if(!fileInput.files || !fileInput.files[0]){
        // If no new file selected but image_url exists, use existing
        if($('#advert-image-url').val()){
            if(callback) callback(true, $('#advert-image-url').val());
            return;
        }
        if(callback) callback(false, 'Please select an image');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'uploadAdvertImage');
    formData.append('image', fileInput.files[0]);
    formData.append('csrf_token', document.querySelector('meta[name="csrf_token"]').getAttribute('content'));
    
    $.ajax({
        url: site.url + '/assets/php/User.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response){
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            if(data.success && Array.isArray(data.success)){
                $('#advert-image-url').val(data.filename);
                if(callback) callback(true, data.filename);
            } else if(data.error && Array.isArray(data.error)){
                if(callback) callback(false, data.error[0] || 'Failed to upload image');
            } else {
                if(callback) callback(false, 'Failed to upload image');
            }
        },
        error: function(){
            if(callback) callback(false, 'Error uploading image');
        }
    });
}

// Load adverts from API
function loadAdverts(){
    $.ajax({
        url: site.url + '/assets/php/User.php?action=getAdverts',
        type: 'POST',
        dataType: 'json',
        data: {
            csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
        },
        success: function(response){
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            if(data.success && data.adverts){
                adverts = data.adverts;
                renderAdverts();
            } else {
                $('#adverts-tbody').html('<tr><td colspan="9" class="text-center text-danger">Error loading adverts</td></tr>');
            }
        },
        error: function(){
            $('#adverts-tbody').html('<tr><td colspan="9" class="text-center text-danger">Error loading adverts</td></tr>');
        }
    });
}

// Render adverts in table
function renderAdverts(){
    const tbody = $('#adverts-tbody');
    if(adverts.length === 0){
        tbody.html('<tr><td colspan="9" class="text-center">No adverts found. Create your first advert above.</td></tr>');
        return;
    }
    
    let html = '';
    adverts.forEach(function(advert, index){
        const statusBadge = advert.is_active == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>';
        const dates = formatDates(advert.starts_at, advert.expires_at);
        // Use image_url_full if available, otherwise construct URL
        let imageUrl = '';
        if(advert.image_url_full) {
            imageUrl = advert.image_url_full;
        } else if(advert.image_url) {
            const baseUrl = site.user_url.endsWith('/') ? site.user_url.slice(0, -1) : site.user_url;
            const imgPath = advert.image_url.startsWith('/') ? advert.image_url.slice(1) : advert.image_url;
            imageUrl = baseUrl + '/asset/img/adverts/' + imgPath;
        }
        
        html += '<tr data-unique-id="' + advert.unique_id + '" data-display-order="' + advert.display_order + '">';
        html += '<td>';
        html += '<div class="btn-group-vertical" role="group">';
        html += '<button type="button" class="btn btn-xs btn-default move-up-btn" data-index="' + index + '" ' + (index === 0 ? 'disabled' : '') + ' title="Move Up">';
        html += '<i class="fa fa-arrow-up"></i>';
        html += '</button>';
        html += '<button type="button" class="btn btn-xs btn-default move-down-btn" data-index="' + index + '" ' + (index === adverts.length - 1 ? 'disabled' : '') + ' title="Move Down">';
        html += '<i class="fa fa-arrow-down"></i>';
        html += '</button>';
        html += '</div>';
        html += '</td>';
        html += '<td><img src="' + imageUrl + '" alt="Advert" style="max-width: 100px; max-height: 60px; object-fit: cover;"></td>';
        html += '<td>' + (advert.title || '<em>No title</em>') + '</td>';
        html += '<td><span class="badge badge-info">' + advert.action_type.toUpperCase() + '</span></td>';
        html += '<td><small>' + (advert.action_value.length > 30 ? advert.action_value.substring(0, 30) + '...' : advert.action_value) + '</small></td>';
        html += '<td>' + advert.duration + 'ms</td>';
        html += '<td>' + statusBadge + '</td>';
        html += '<td><small>' + dates + '</small></td>';
        html += '<td>';
        html += '<button class="btn btn-sm btn-primary" onclick="editAdvert(\'' + advert.unique_id + '\')"><i class="fa fa-edit"></i> Edit</button> ';
        html += '<button class="btn btn-sm btn-danger" onclick="deleteAdvert(\'' + advert.unique_id + '\')"><i class="fa fa-trash"></i> Delete</button>';
        html += '</td>';
        html += '</tr>';
    });
    
    tbody.html(html);
    
    // Update move buttons state
    updateAdvertMoveButtons();
}

// Format dates for display
function formatDates(startsAt, expiresAt){
    let text = '';
    if(startsAt){
        text += 'Start: ' + new Date(startsAt * 1000).toLocaleString() + '<br>';
    }
    if(expiresAt){
        text += 'Expiry: ' + new Date(expiresAt * 1000).toLocaleString();
    }
    if(!text){
        text = '<em>No date restrictions</em>';
    }
    return text;
}

// Edit advert function
function editAdvert(uniqueId){
    const advert = adverts.find(a => a.unique_id === uniqueId);
    if(!advert){
        Swal.fire({
            type: 'error',
            title: 'Error!',
            text: 'Advert not found',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    editingUniqueId = uniqueId;
    $('#form-title').text('Edit Advert');
    $('#form-action').val('update');
    $('#form-unique-id').val(advert.unique_id);
    $('#advert-image-url').val(advert.image_url);
    $('#preview-img').attr('src', advert.image_url_full);
    $('#image-preview').show();
    $('#advert-title').val(advert.title || '');
    $('#advert-description').val(advert.description || '');
    $('#button-text').val(advert.button_text || '');
    $('#action-type').val(advert.action_type);
    $('#action-value').val(advert.action_value);
    $('#display-order').val(advert.display_order);
    $('#is-active').val(advert.is_active);
    $('#duration').val(advert.duration);
    
    if(advert.starts_at){
        const startDate = new Date(advert.starts_at * 1000);
        $('#starts-at').val(formatDateForInput(startDate));
    } else {
        $('#starts-at').val('');
    }
    
    if(advert.expires_at){
        const expireDate = new Date(advert.expires_at * 1000);
        $('#expires-at').val(formatDateForInput(expireDate));
    } else {
        $('#expires-at').val('');
    }
    
    updateActionValueLabel();
    $('#submit-btn').text('Update Advert');
    $('#cancel-btn').show();
    
    // Scroll to form
    $('html, body').animate({
        scrollTop: $('#advert-form').offset().top - 100
    }, 500);
}

// Format date for input field
function formatDateForInput(date){
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return year + '-' + month + '-' + day + 'T' + hours + ':' + minutes;
}

// Delete advert function with SweetAlert2
function deleteAdvert(uniqueId){
    Swal.fire({
        type: 'warning',
        title: 'Delete Advert?',
        text: 'Are you sure you want to delete this advert? This action cannot be undone.',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.value) {
            Swal.fire({
                type: 'info',
                title: 'Deleting Advert',
                allowOutsideClick: false,
                html: '<hr>Please wait...',
                onBeforeOpen: () => {
                    Swal.showLoading();
                    
                    $.ajax({
                        url: site.url + '/assets/php/User.php?action=deleteAdvert',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            unique_id: uniqueId,
                            csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
                        },
                        success: function(response){
                            const data = response;
                            setTimeout(function () {
                                Swal.close();
                                if(data.success && Array.isArray(data.success)){
                                    Swal.fire({
                                        type: 'success',
                                        title: 'Deleted!',
                                        text: data.success[0] || 'Advert deleted successfully',
                                        confirmButtonText: 'OK'
                                    }).then(function() {
                                        loadAdverts();
                                    });
                                } else if(data.error && Array.isArray(data.error)){
                                    Swal.fire({
                                        type: 'error',
                                        title: 'Error!',
                                        text: data.error[0] || 'Failed to delete advert',
                                        confirmButtonText: 'OK'
                                    });
                                } else {
                                    Swal.fire({
                                        type: 'error',
                                        title: 'Error!',
                                        text: 'Failed to delete advert',
                                        confirmButtonText: 'OK'
                                    });
                                }
                            }, 500);
                        },
                        error: function(xhr, status, error){
                            Swal.close();
                            var errorMsg = 'Error deleting advert. Please try again.';
                            if(xhr.responseText){
                                try {
                                    var errorData = JSON.parse(xhr.responseText);
                                    if(errorData.msg) errorMsg = errorData.msg;
                                    else if(errorData.error && Array.isArray(errorData.error)) errorMsg = errorData.error[0];
                                } catch(e) {
                                    // If response is not JSON, use default message
                                }
                            }
                            Swal.fire({
                                type: 'error',
                                title: 'Error!',
                                text: errorMsg,
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        }
    });
}

// Update move buttons state for adverts
function updateAdvertMoveButtons(){
    const $rows = $('#adverts-tbody tr');
    $rows.each(function(index){
        const $upBtn = $(this).find('.move-up-btn');
        const $downBtn = $(this).find('.move-down-btn');
        
        if(index === 0){
            $upBtn.prop('disabled', true).addClass('disabled');
        } else {
            $upBtn.prop('disabled', false).removeClass('disabled');
        }
        
        if(index === $rows.length - 1){
            $downBtn.prop('disabled', true).addClass('disabled');
        } else {
            $downBtn.prop('disabled', false).removeClass('disabled');
        }
    });
    
    // Show save order button if there are multiple adverts
    if($rows.length > 1){
        $('#save-advert-order-btn').show();
    } else {
        $('#save-advert-order-btn').hide();
    }
}

// Move advert up
$(document).on('click', '#adverts-tbody .move-up-btn', function(e){
    e.preventDefault();
    e.stopPropagation();
    const $row = $(this).closest('tr');
    const $prevRow = $row.prev('tr');
    
    if($prevRow.length > 0 && !$(this).prop('disabled')){
        $row.insertBefore($prevRow);
        updateAdvertMoveButtons();
        $('#save-advert-order-btn').show();
    }
});

// Move advert down
$(document).on('click', '#adverts-tbody .move-down-btn', function(e){
    e.preventDefault();
    e.stopPropagation();
    const $row = $(this).closest('tr');
    const $nextRow = $row.next('tr');
    
    if($nextRow.length > 0 && !$(this).prop('disabled')){
        $row.insertAfter($nextRow);
        updateAdvertMoveButtons();
        $('#save-advert-order-btn').show();
    }
});

// Save advert order
function saveOrder(){
    const orders = [];
    $('#adverts-tbody tr').each(function(index){
        orders.push({
            unique_id: $(this).data('unique-id'),
            display_order: index + 1
        });
    });
    
    $.ajax({
        url: site.url + '/assets/php/User.php',
        type: 'POST',
        data: {
            action: 'reorderAdverts',
            orders: JSON.stringify(orders),
            csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
        },
        success: function(response){
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            if(data.success && Array.isArray(data.success)){
                toastr.success(data.success[0] || 'Order saved successfully', 'Success!');
                loadAdverts();
            } else if(data.error && Array.isArray(data.error)){
                toastr.error(data.error[0] || 'Error saving order', 'Error!');
            } else {
                toastr.error('Error saving order', 'Error!');
            }
        },
        error: function(){
            toastr.error('Error saving order', 'Error!');
        }
    });
}

// Reset advert form
function resetForm(){
    editingUniqueId = null;
    // Reset all form fields
    $('#advert-form')[0].reset();
    // Handle custom elements that aren't standard form fields
    $('#form-title').text('Create New Advert');
    $('#form-action').val('create');
    $('#form-unique-id').val('');
    $('#advert-image-url').val('');
    $('#preview-img').attr('src', '');
    $('#image-preview').hide();
    $('#submit-btn').text('Create Advert');
    $('#cancel-btn').hide();
    updateActionValueLabel();
}

// Handle Advert Form Submission
$(document).on('submit', '#advert-form', function(e) {
    e.preventDefault();
    
    // Validate required fields
    var fileInput = document.getElementById('advert-image');
    var hasNewFile = fileInput && fileInput.files && fileInput.files.length > 0;
    var existingImageUrl = $('#advert-image-url').val();
    var actionValue = $('#action-value').val();
    
    // Check if image is provided (either new file or existing URL)
    if(!hasNewFile && (!existingImageUrl || existingImageUrl.trim() === '')) {
        Swal.fire({
            type: 'error',
            title: 'Error!',
            text: 'Please select an advert image',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    if(!actionValue || actionValue.trim() === '') {
        Swal.fire({
            type: 'error',
            title: 'Error!',
            text: 'Please enter an action value',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    Swal.fire({
        type: 'info',
        title: 'Saving Advert',
        allowOutsideClick: false,
        html: '<hr>please wait...',
        onBeforeOpen: () => {
            Swal.showLoading();
            
            // Upload image first if a new file is selected
            if(hasNewFile && typeof uploadImage === 'function') {
                uploadImage(function(success, filename) {
                    if(!success) {
                        Swal.close();
                        Swal.fire({
                            type: 'error',
                            title: 'Upload Failed!',
                            text: filename || 'Failed to upload image',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }
                    
                    // Image uploaded successfully, now submit the form
                    submitAdvertForm();
                });
            } else {
                // No new file, submit form directly
                submitAdvertForm();
            }
        },
    });
});

function submitAdvertForm() {
    var formData = new FormData($('#advert-form')[0]);
    var action = $('#form-action').val();
    formData.set('action', action === 'create' ? 'createAdvert' : 'updateAdvert');
    
    // Add CSRF token
    var csrfMetaTag = document.querySelector('meta[name="csrf_token"]');
    if(csrfMetaTag) {
        formData.append('csrf_token', csrfMetaTag.getAttribute('content'));
    }
    
    $.ajax({
        url: site.url + '/assets/php/User.php',
        type: 'POST',
        cache: false,
        dataType: 'JSON',
        contentType: false,
        processData: false,
        data: formData,
        success: function(response){
            setTimeout(function () {
                Swal.close();
                if (response.success && Array.isArray(response.success)) {
                    toastr.success(response.success[0] || 'Advert saved successfully', 'Success!');
                    // Clear and reset form after both create and update
                    resetForm();
                    // Reload adverts list
                    if(typeof loadAdverts === 'function') {
                        loadAdverts();
                    } else {
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    }
                } else if(response.error && Array.isArray(response.error)) {
                    var errorMsg = response.error.join('<br>');
                    toastr.error(errorMsg, 'Error Notice!');
                } else {
                    toastr.error('Failed to save advert', 'Error Notice!');
                }
            }, 500);
        },
        error: function(xhr, status, error){
            Swal.close();
            toastr.error('Failed to save advert. Please try again.', 'Error Notice!');
        }
    });
}

// Notification Details Page
$(document).ready(function() {
    // Check if we're on the notification details page
    if ($('#notification-details').length) {
        const notificationBox = $('.box[data-notification-id]');
        if (notificationBox.length) {
            const notificationId = notificationBox.data('notification-id');
            if (notificationId) {
                loadNotificationDetails(notificationId);
                loadNotificationStats(notificationId);
            }
        }
    }
});

function loadNotificationDetails(notificationId) {
    $.ajax({
        url: site.url + '/api/notification-api?action=get-notification-stats&notification_id=' + encodeURIComponent(notificationId),
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.error) {
                $('#notification-details').html('<div class="alert alert-danger">' + (response.message || 'Error loading notification details') + '</div>');
                return;
            }
            
            const notification = response.notification;
            if (!notification) {
                $('#notification-details').html('<div class="alert alert-warning">Notification not found</div>');
                return;
            }
            
            const createdDate = notification.created_at ? new Date(notification.created_at * 1000).toLocaleString() : 'N/A';
            const statusBadge = notification.status == 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Inactive</span>';
            const typeLabel = notification.type === 'notification' ? 'Notification' : 'Message Board';
            
            let targetTypeLabel = notification.target_type || 'N/A';
            if (targetTypeLabel === 'all') targetTypeLabel = 'All Users';
            else if (targetTypeLabel === 'buyers') targetTypeLabel = 'Buyers Only';
            else if (targetTypeLabel === 'sellers') targetTypeLabel = 'Sellers Only';
            else if (targetTypeLabel === 'specific') targetTypeLabel = 'Specific Users';
            
            let targetUsersHtml = '';
            if (notification.target_users) {
                try {
                    const targetUsers = typeof notification.target_users === 'string' ? JSON.parse(notification.target_users) : notification.target_users;
                    if (Array.isArray(targetUsers) && targetUsers.length > 0) {
                        targetUsersHtml = '<div class="mt-2"><strong>Target User IDs:</strong><br><small>' + targetUsers.join(', ') + '</small></div>';
                    }
                } catch(e) {
                    // Ignore parse errors
                }
            }
            
            const html = `
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Notification ID</th>
                                <td>${notification.notification_id || 'N/A'}</td>
                            </tr>
                            <tr>
                                <th>Title</th>
                                <td><strong>${notification.title || 'N/A'}</strong></td>
                            </tr>
                            <tr>
                                <th>Type</th>
                                <td>${typeLabel}</td>
                            </tr>
                            <tr>
                                <th>Target Type</th>
                                <td>${targetTypeLabel}${targetUsersHtml}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>${statusBadge}</td>
                            </tr>
                            <tr>
                                <th>Created At</th>
                                <td>${createdDate}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Message:</strong></label>
                            <div class="well" style="min-height: 200px; max-height: 400px; overflow-y: auto;">
                                ${notification.message || 'No message content'}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#notification-details').html(html);
        },
        error: function(xhr, status, error) {
            $('#notification-details').html('<div class="alert alert-danger">Error loading notification details. Please try again.</div>');
        }
    });
}

function loadNotificationStats(notificationId) {
    $.ajax({
        url: site.url + '/api/notification-api?action=get-notification-stats&notification_id=' + encodeURIComponent(notificationId),
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.error) {
                $('#notification-stats').html('<div class="alert alert-danger">' + (response.message || 'Error loading statistics') + '</div>');
                return;
            }
            
            const stats = response.stats || {};
            const readRate = stats.read_rate || 0;
            
            const html = `
                <div class="row">
                    <div class="col-md-3">
                        <div class="info-box bg-aqua">
                            <span class="info-box-icon"><i class="fa fa-users"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Recipients</span>
                                <span class="info-box-number">${stats.total_recipients || 0}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box bg-green">
                            <span class="info-box-icon"><i class="fa fa-check"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Read</span>
                                <span class="info-box-number">${stats.read_count || 0}</span>
                                <div class="progress">
                                    <div class="progress-bar" style="width: ${readRate}%"></div>
                                </div>
                                <span class="progress-description">${readRate.toFixed(1)}% read rate</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box bg-yellow">
                            <span class="info-box-icon"><i class="fa fa-envelope"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Unread</span>
                                <span class="info-box-number">${stats.unread_count || 0}</span>
                                <div class="progress">
                                    <div class="progress-bar" style="width: ${100 - readRate}%"></div>
                                </div>
                                <span class="progress-description">${(100 - readRate).toFixed(1)}% unread</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box bg-red">
                            <span class="info-box-icon"><i class="fa fa-times"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Failed</span>
                                <span class="info-box-number">${stats.failed_count || 0}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#notification-stats').html(html);
        },
        error: function(xhr, status, error) {
            $('#notification-stats').html('<div class="alert alert-danger">Error loading statistics. Please try again.</div>');
        }
    });
}

