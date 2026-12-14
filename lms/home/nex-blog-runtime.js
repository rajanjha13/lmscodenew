(function () {
  'use strict';

  if (window.__NEX_BLOG_RUNTIME__) {
    window.__NEX_BLOG_RUNTIME__.schedule();
    return;
  }

  var timer = 0;

  function escapeAttribute(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  function scriptMarkup(script) {
    var attributes = Array.prototype.map
      .call(script.attributes, function (attr) {
        if (attr.name === 'data-nex-executed') return '';
        return ' ' + attr.name + '="' + escapeAttribute(attr.value) + '"';
      })
      .join('');
    var code = (script.textContent || '').replace(/<\/script/gi, '<\\/script');
    return '<script' + attributes + '>' + code + '<\/script>';
  }

  function mountQuizFrame() {
    var container = document.querySelector('.nex-blog-content');
    if (!container || container.querySelector('iframe[data-nex-quiz-frame="true"]')) {
      return false;
    }

    var quiz = container.querySelector(
      '#nex-quiz-app, #nex-sem4-quiz-app, [data-nex-quiz-app="true"]'
    );
    if (!quiz) return false;

    var scripts = Array.prototype.slice.call(container.querySelectorAll('script'));
    if (!scripts.length) return false;

    var quizClone = quiz.cloneNode(true);
    Array.prototype.forEach.call(quizClone.querySelectorAll('script'), function (script) {
      script.remove();
    });

    var pageUrl = window.location.href.split('#')[0];
    var bootstrapCode =
      '<script>window.NEX_BLOG_URL=' + JSON.stringify(pageUrl) + ';' +
      'try{history.replaceState(null,"",window.NEX_BLOG_URL);}catch(e){}<\/script>';
    var resizeCode =
      '<script>(function(){' +
      'var root=document.querySelector("#nex-quiz-app,#nex-sem4-quiz-app,[data-nex-quiz-app=true]");' +
      'var lastHeight=0;var resizeQueued=false;' +
      'function resize(){resizeQueued=false;if(!root||!window.frameElement)return;' +
      'var h=Math.ceil(root.getBoundingClientRect().height);' +
      'if(h>0&&Math.abs(h-lastHeight)>1){lastHeight=h;window.frameElement.style.height=Math.max(420,h+2)+"px";}}' +
      'function queueResize(){if(resizeQueued)return;resizeQueued=true;requestAnimationFrame(resize);}' +
      'if(root&&window.ResizeObserver)new ResizeObserver(queueResize).observe(root);' +
      'addEventListener("load",resize);addEventListener("resize",resize);' +
      'document.addEventListener("click",function(){setTimeout(queueResize,50);setTimeout(queueResize,400);});' +
      'setTimeout(resize,0);setTimeout(resize,500);' +
      '})();<\/script>';

    var srcdoc =
      '<!doctype html><html><head><meta charset="utf-8">' +
      '<meta name="viewport" content="width=device-width,initial-scale=1">' +
      '<base href="' + escapeAttribute(pageUrl) + '">' +
      '<style>html,body{margin:0;padding:0;background:transparent;overflow:hidden}' +
      'body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif}</style>' +
      '</head><body>' +
      quizClone.outerHTML +
      bootstrapCode +
      scripts.map(scriptMarkup).join('') +
      resizeCode +
      '</body></html>';

    var frame = document.createElement('iframe');
    frame.setAttribute('data-nex-quiz-frame', 'true');
    frame.setAttribute('title', 'Interactive MCQ quiz');
    frame.setAttribute('scrolling', 'no');
    frame.setAttribute(
      'sandbox',
      'allow-scripts allow-same-origin allow-forms allow-popups allow-modals'
    );
    frame.setAttribute('allow', 'clipboard-write; web-share; fullscreen');
    frame.style.width = '100%';
    frame.style.minHeight = '420px';
    frame.style.height = '420px';
    frame.style.border = '0';
    frame.style.overflow = 'hidden';
    frame.style.display = 'block';
    frame.style.background = 'transparent';
    frame.srcdoc = srcdoc;

    quiz.replaceWith(frame);
    scripts.forEach(function (script) {
      script.remove();
    });
    return true;
  }

  function schedule() {
    window.clearTimeout(timer);
    timer = window.setTimeout(mountQuizFrame, 900);
  }

  function start() {
    schedule();
    new MutationObserver(function (mutations) {
      var changed = mutations.some(function (mutation) {
        var target = mutation.target;
        if (
          target &&
          target.nodeType === 1 &&
          ((target.matches && target.matches('.nex-blog-content')) ||
            (target.closest && target.closest('.nex-blog-content')))
        ) {
          return true;
        }
        return Array.prototype.some.call(mutation.addedNodes || [], function (node) {
          return Boolean(
            node.nodeType === 1 &&
              ((node.matches && node.matches('.nex-blog-content')) ||
                (node.querySelector && node.querySelector('.nex-blog-content')))
          );
        });
      });
      if (changed) schedule();
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  window.__NEX_BLOG_RUNTIME__ = { schedule: schedule };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();
