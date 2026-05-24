package com.skyticket.api.service;

import com.skyticket.api.dto.CalculateRequest;
import com.skyticket.api.dto.CalculateResponse;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Service;

import java.util.Map;

@Service
public class BookingPriceService {
    private final JdbcTemplate jdbcTemplate;

    public BookingPriceService(JdbcTemplate jdbcTemplate) {
        this.jdbcTemplate = jdbcTemplate;
    }

    public CalculateResponse calculate(CalculateRequest request) {
        if (request.getFlightId() == null || request.getPassengerCount() == null || request.getPassengerCount() <= 0) {
            throw new IllegalArgumentException("Dữ liệu tính giá không hợp lệ.");
        }

        String ticketClass = request.getTicketClass() == null ? "economy" : request.getTicketClass();
        int passengerCount = Math.min(Math.max(request.getPassengerCount(), 1), 6);

        Map<String, Object> flight = jdbcTemplate.queryForMap(
                "SELECT economy_price, business_price FROM flights WHERE id = ?",
                request.getFlightId()
        );

        double price = "business".equalsIgnoreCase(ticketClass)
                ? ((Number) flight.get("business_price")).doubleValue()
                : ((Number) flight.get("economy_price")).doubleValue();

        double baseAmount = price * passengerCount;
        double taxAmount = baseAmount * 0.08;
        double serviceFee = 50000 * passengerCount;
        double discountAmount = 0;

        String promoCode = request.getPromoCode() == null ? "" : request.getPromoCode().trim().toUpperCase();
        if (!promoCode.isBlank()) {
            try {
                Map<String, Object> promo = jdbcTemplate.queryForMap(
                        "SELECT discount_percent FROM promotions WHERE promo_code = ? AND status = 'active' " +
                                "AND start_date <= CURDATE() AND end_date >= CURDATE() " +
                                "AND (usage_limit = 0 OR usage_count < usage_limit)",
                        promoCode
                );
                discountAmount = baseAmount * (((Number) promo.get("discount_percent")).doubleValue() / 100.0);
            } catch (Exception ignored) {
                discountAmount = 0;
            }
        }

        double totalAmount = Math.max(0, baseAmount + taxAmount + serviceFee - discountAmount);
        return new CalculateResponse(baseAmount, taxAmount, serviceFee, discountAmount, totalAmount);
    }
}
