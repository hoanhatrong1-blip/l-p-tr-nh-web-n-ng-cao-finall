package com.skyticket.api.controller;

import com.skyticket.api.dto.CalculateRequest;
import com.skyticket.api.dto.CalculateResponse;
import com.skyticket.api.service.BookingPriceService;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/bookings")
@CrossOrigin(origins = "*")
public class BookingApiController {
    private final BookingPriceService bookingPriceService;

    public BookingApiController(BookingPriceService bookingPriceService) {
        this.bookingPriceService = bookingPriceService;
    }

    @PostMapping("/calculate")
    public CalculateResponse calculate(@RequestBody CalculateRequest request) {
        return bookingPriceService.calculate(request);
    }
}
