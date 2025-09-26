jQuery(document).ready(function($){

	let _isclick = false;

	$(window).resize(function(e){

		if($(".tdc-container2").length && $(window).width() > 599){
			$(".tdc-container2 > i").css("top", "");
			$(".tdc-container2 > i").css("right", "");
			$(".tdc-container2").removeClass("movil");
			$(".tdc-container2 > i > h3").remove();
			if($(".tdc-container2").hasClass("visible")){
				$(".tdc-container2").css("width", "");
				$(".tdc-container2").css("padding", "");
			}else{
				$(".tdc-container2").css("width", 0);
				$(".tdc-container2").css("padding", 0);
			}
			$(".search-box").slideUp();
		}else if($(".tdc-container2").length && $(window).width() < 600){
			$(".tdc-container2 > i").css("right", 0);
			$(".tdc-container2").addClass("movil");
			$(".tdc-container2").css("width", "");
			$(".tdc-container2").css("padding", "");
			if(!$(".tdc-container2 > i > h3").length)$(".tdc-container2 > i").append($("<h3 />",{html: $(".tdc-container > span:first").text()}));
			$(".tdc-container2 > i").css("right", "").css("top", "");
			$(".tdc-container2.movil").css("top", "");
		}
	});

	$(window).scroll(function() {
		if($(window).scrollTop() > 0 && $(".tdc-container").length){
			var dif = 90;
			var element = null;
			var ditancia = 90;
			if($(window).width() < 600){
				dif = 120;
				ditancia = 120;
			} 
			if($(".tdc-container").offset().top + $(".tdc-container").height() - $(window).scrollTop() <= dif){
				if($(".tdc-container2:hidden").length) $(".tdc-container2 > i > h3").html($(".tdc-container > span:first").text());
				$(".tdc-container2").fadeIn();
			}else{
				$(".tdc-container2").fadeOut();
				element = null;
				$("[tdc],[tdci]").removeClass("active");
			}	
			
			$("[tdci]").each(function(k,v){
				if(!element){
					element = $(v);
				}else{
					var act = element.offset().top - $(window).scrollTop();
					var com = $(v).offset().top - $(window).scrollTop();
					if(com <= (ditancia) && com > act){
						element = $(v);
					}
				}
			});

			if(!element.hasClass("active") && element.offset().top - $(window).scrollTop() <= (ditancia)){
				$("[tdc],[tdci]").removeClass("active");
				$("[tdc='"+element.attr("tdci")+"']").addClass("active");
				element.addClass("active");
				if($(window).width() < 600){
					var _n = $("<h3 />",{text: element.text()});var _t = $(".tdc-container2 > i").width() - 35;
					$(".tdc-container2 > i > h3").animate({marginLeft: -_t}, 500, function(){$(this).remove()});
					$(".tdc-container2 > i").append(_n);
				}
				var _co = $(".tdc-container2 > div > ul");
				var _el = $(".tdc-container2 [tdc='"+element.attr("tdci")+"']");
				var _oe = _el.parents("li").prevAll(".tdc-sub-list");
				var _ne = _el.parents("li").nextAll(".tdc-sub-list");

				_el.parents(".tdc-sub-list").slideDown();
				_el.parents(".tdc-sub-list").prev().find("i").addClass("open");
				
				if(_oe.hasClass("tdc-sub-list")){
					_oe.slideUp();
					_oe.each(function(k,e){
						$(e).prev().find("i").removeClass("open");
					});
				}

				if(_ne.hasClass("tdc-sub-list")){
					_ne.slideUp();
					_ne.each(function(k,e){
						$(e).prev().find("i").removeClass("open");
					});
				}
				
				if(!_isclick && $(".tdc-container2").hasClass("visible")){

					var _e2 = _el.parents("li");
					var _te = _co.height();
					var _um = ((_te-100)/2);
					var _ds = _e2.offset().top - _co.offset().top;
					var _st = _e2[0].offsetTop - (_te / 2);

					if(_ds > _um || _ds < _um){
						_co.animate({ scrollTop: _st });
					}
				}
			}
		}
	});

	$(window).resize();
	$(window).scroll();

	$("[tdc]").click(function(e){
		e.preventDefault();
		var target = $('[tdci="'+$(this).attr("tdc")+'"]');
		var ditancia = -80;

		if($(window).width() < 600) ditancia -= 30;
		
		_isclick = true;

		var _co = $(".tdc-container2 > div > ul");
		var _el = $(this);
		var _e2 = _el.parents("li");
		var _te = _co.height();
		var _um = ((_te-100)/2);
		var _ds = _e2.offset().top - _co.offset().top;
		var _st = _e2[0].offsetTop - (_te / 2);

		if(_ds > _um || _ds < _um){
			_co.animate({ scrollTop: _st });
		}
		
        if (target.length){
            var top = target.offset().top + ditancia;
            $('html,body').animate({scrollTop: top}, 1000, "swing", function(){ _isclick = false; });
            if($(this).parents(".tdc-container2").length && $(window).width() < 1700){
            	$(this).parents(".tdc-container2").find("i.btn").click();
            }
            return false;
        }
	});

	$(".tdc-container2 i.btn").click(function(e){
		e.preventDefault();
		$(this).toggleClass("iconmoon-menu");
		$(this).toggleClass("iconmoon-cross");
		$(this).parents(".tdc-container2").toggleClass("visible");
		if($(this).parents(".tdc-container2").hasClass("visible")){
			$(this).parents(".tdc-container2").css("width", "");
			$(this).parents(".tdc-container2").css("padding", "");
		}else{
			$(this).parents(".tdc-container2").css("width", 0);
			$(this).parents(".tdc-container2").css("padding", 0);
		}
		$(this).next("div").find(".tdc-list").show();
		if($(window).width() < 600){
			$(this).next("div").show();
			var _co = $(".tdc-container2 > div > ul");
			var _el = $(".tdc-container2 [tdc].active");
			var _e2 = _el.parents("li");
			var _te = _co.height();
			var _um = ((_te-100)/2);
			var _ds = _e2.offset().top - _co.offset().top;
			var _st = _e2[0].offsetTop - (_te / 2);

			if(_ds > _um || _ds < _um){
				_co.animate({ scrollTop: _st });
			}
		}else{
			$(this).next("div").slideToggle();
			if($(this).parents(".tdc-container2").hasClass("visible")){
				setTimeout(() => {
				  	var _co = $(".tdc-container2 > div > ul");
					var _el = $(".tdc-container2 [tdc].active");
					var _e2 = _el.parents("li");
					var _te = _co.height();
					var _um = ((_te-100)/2);
					var _ds = _e2.offset().top - _co.offset().top;
					var _st = _e2[0].offsetTop - (_te / 2);

					if(_ds > _um || _ds < _um){
						_co.animate({ scrollTop: _st });
					}
				}, 500);
			}
		}
	})

	$(".tdc-container > span").click(function(e){
		e.preventDefault();
		$(this).next(".tdc-list").slideToggle();
	})

	$(".tdc-sub-list").each(function(k,v){
		$(v).prev()
		.addClass("tdc-lists")
		.append($("<i />",{icon: 'icomoon', class: "iconmoon-play3"})
		.click(function(e){
			$(this).toggleClass("open");
			e.preventDefault();
			$(this).parents(".tdc-lists").next(".tdc-sub-list").slideToggle();
		}));
	})
});