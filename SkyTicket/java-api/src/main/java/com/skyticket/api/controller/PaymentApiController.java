package com.skyticket.api.controller;

import org.springframework.web.bind.annotation.*;

import java.time.LocalDateTime;
import java.util.Map;
import java.util.UUID;

@RestController
@RequestMapping("/api/payments")
@CrossOrigin(origins = "*")
public class PaymentApiController {
    @PostMapping("/mock")
    public Map<String, Object> mockPayment(@RequestBody Map<String, Object> request) {
        return Map.of(
                "success", true,
                "transactionCode", "PAY" + UUID.randomUUID().toString().replace("-", "").substring(0, 10).toUpperCase(),
                "paidAt", LocalDateTime.now().toString(),
                "message", "Thanh toán giả lập thành công"
        );
    }
}
