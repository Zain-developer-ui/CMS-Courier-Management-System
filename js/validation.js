// FASTER — Frontend Validation Helper

function validatePhone(v){ return /^[0-9]{10,13}$/.test(v.replace(/[\s\-]/g,'')); }
function validateCNIC(v){ return /^\d{5}-\d{7}-\d{1}$/.test(v); }
function validateEmail(v){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }
function validateName(v){ return v.trim().length >= 3; }
function validateWeight(v){ var n=parseFloat(v); return !isNaN(n)&&n>0&&n<=500; }
function validatePassword(v){
    return v.length>=8 && /[A-Z]/.test(v) && /[0-9]/.test(v) && /[^A-Za-z0-9]/.test(v);
}

function showFieldError(input, msg){
    clearFieldError(input);
    input.style.borderColor='#f85149';
    var err=document.createElement('small');
    err.className='field-error';
    err.style.cssText='color:#f85149;font-size:11px;display:block;margin-top:4px;';
    err.textContent=msg;
    input.parentNode.appendChild(err);
}
function clearFieldError(input){
    input.style.borderColor='';
    var e=input.parentNode.querySelector('.field-error');
    if(e) e.remove();
}
function showFieldOk(input){
    clearFieldError(input);
    input.style.borderColor='#3fb950';
}

// Auto-format CNIC
document.querySelectorAll('.cnic-input').forEach(function(inp){
    inp.addEventListener('input',function(){
        var v=this.value.replace(/[^0-9]/g,'');
        if(v.length>5) v=v.slice(0,5)+'-'+v.slice(5);
        if(v.length>13) v=v.slice(0,13)+'-'+v.slice(13);
        this.value=v.slice(0,15);
    });
    inp.addEventListener('blur',function(){
        if(this.value&&!validateCNIC(this.value)) showFieldError(this,'Format: 12345-1234567-1');
        else if(this.value) showFieldOk(this);
    });
});

// Phone validation
document.querySelectorAll('input[name*="phone"]').forEach(function(inp){
    inp.addEventListener('blur',function(){
        var v=this.value.replace(/[\s\-]/g,'');
        if(v&&!validatePhone(v)) showFieldError(this,'Must be 10-13 digits (e.g. 03001234567)');
        else if(v) showFieldOk(this);
    });
});

// Email validation
document.querySelectorAll('input[type="email"]').forEach(function(inp){
    inp.addEventListener('blur',function(){
        if(this.value&&!validateEmail(this.value)) showFieldError(this,'Enter a valid email address');
        else if(this.value) showFieldOk(this);
    });
});

// Password strength (signup form)
var pwdInput = document.getElementById('password');
if(pwdInput){
    var strengthBar = document.createElement('div');
    strengthBar.style.cssText='margin-top:6px;';
    strengthBar.innerHTML='<div id="pwd-bar" style="height:4px;border-radius:2px;background:#30363d;overflow:hidden;"><div id="pwd-fill" style="height:100%;width:0;transition:width .3s,background .3s;border-radius:2px;"></div></div><small id="pwd-hint" style="font-size:11px;color:#8b949e;display:block;margin-top:4px;"></small>';
    pwdInput.parentNode.parentNode.appendChild(strengthBar);

    pwdInput.addEventListener('input',function(){
        var v=this.value;
        var score=0; var hints=[];
        if(v.length>=8) score++; else hints.push('8+ chars');
        if(/[A-Z]/.test(v)) score++; else hints.push('1 uppercase');
        if(/[0-9]/.test(v)) score++; else hints.push('1 number');
        if(/[^A-Za-z0-9]/.test(v)) score++; else hints.push('1 symbol');
        var colors=['#f85149','#d29922','#d29922','#3fb950','#3fb950'];
        document.getElementById('pwd-fill').style.width=(score*25)+'%';
        document.getElementById('pwd-fill').style.background=colors[score];
        document.getElementById('pwd-hint').textContent=score===4?'✓ Strong password':('Need: '+hints.join(', '));
        document.getElementById('pwd-hint').style.color=colors[score];
    });

    var _pwdEyeClicked = false;
    // Eye buttons ke liye mousedown pe flag set karo (blur se pehle fire hota hai)
    document.querySelectorAll('.input-group-append .input-group-text').forEach(function(btn){
        btn.addEventListener('mousedown', function(){ _pwdEyeClicked = true; setTimeout(function(){ _pwdEyeClicked = false; }, 200); });
    });

    pwdInput.addEventListener('blur',function(){
        if(_pwdEyeClicked) return;
        if(this.value&&!validatePassword(this.value))
            showFieldError(this,'Min 8 chars, 1 uppercase, 1 number, 1 symbol');
        else if(this.value) showFieldOk(this);
    });
}

// Confirm password match
var confirmPwd = document.getElementById('confirm_password');
if(confirmPwd){
    confirmPwd.addEventListener('blur',function(){
        if(typeof _pwdEyeClicked !== 'undefined' && _pwdEyeClicked) return;
        var p=document.getElementById('password');
        if(p&&this.value&&this.value!==p.value) showFieldError(this,'Passwords do not match');
        else if(this.value) showFieldOk(this);
    });
}

// OTP input — numbers only
var otpInput=document.querySelector('input[name="otp_input"]');
if(otpInput){
    otpInput.addEventListener('input',function(){
        this.value=this.value.replace(/[^0-9]/g,'').slice(0,6);
    });
}

// Generic required field check on all forms
document.querySelectorAll('form').forEach(function(form){
    form.addEventListener('submit',function(e){
        var valid=true;
        form.querySelectorAll('input[required],select[required],textarea[required]').forEach(function(f){
            if(!f.value.trim()){
                showFieldError(f,'This field is required');
                valid=false;
            }
        });
        if(!valid) e.preventDefault();
    });
});
