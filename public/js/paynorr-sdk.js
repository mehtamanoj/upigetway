(function (global) {
    'use strict';

    function Paynorr(options) {
        options = options || {};
        this.paymentUrl = options.paymentUrl;
        this.statusUrl = options.statusUrl;
        this.callbacks = options.callbacks || {};
        this.interval = options.interval || 3000;
        this.popup = null;
        this.timer = null;
    }

    Paynorr.prototype.emit = function (name, data) {
        if (typeof this.callbacks[name] === 'function') this.callbacks[name](data);
    };

    Paynorr.prototype.pay = function () {
        var self = this;
        var width = 460;
        var height = 720;
        var left = Math.max(0, (global.screen.width - width) / 2);
        var top = Math.max(0, (global.screen.height - height) / 2);
        this.popup = global.open(this.paymentUrl, 'paynorr_payment', 'width=' + width + ',height=' + height + ',left=' + left + ',top=' + top);
        if (!this.popup) {
            global.location.href = this.paymentUrl;
            return;
        }
        this.popup.focus();
        clearInterval(this.timer);
        this.timer = setInterval(function () { self.check(); }, this.interval);
    };

    Paynorr.prototype.check = function () {
        var self = this;
        if (this.busy || !this.popup) return;
        var closed = this.popup.closed;
        if (closed) clearInterval(this.timer);
        if (!this.statusUrl) {
            if (closed) {
                this.close();
                this.emit('onClose');
            }
            return;
        }
        this.busy = true;
        fetch(this.statusUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (body) {
                self.busy = false;
                if (!self.popup) return;
                var result = body.result || body;
                var status = String(result.status || '').toUpperCase();
                if (status === 'SUCCESS') {
                    self.close();
                    self.emit('onSuccess', body);
                } else if (status === 'FAILURE' || status === 'FAILED' || status === 'EXPIRED') {
                    self.close();
                    self.emit('onFailure', body);
                } else if (closed) {
                    self.close();
                    self.emit('onClose', body);
                }
            })
            .catch(function (error) {
                self.busy = false;
                if (closed) {
                    self.close();
                    self.emit('onClose');
                }
                self.emit('onError', error);
            });
    };

    Paynorr.prototype.close = function () {
        clearInterval(this.timer);
        if (this.popup && !this.popup.closed) this.popup.close();
        this.popup = null;
    };

    global.Paynorr = Paynorr;
})(window);
