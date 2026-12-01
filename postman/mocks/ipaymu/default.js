const http = require("node:http");

let lastPayment = null;

const server = http.createServer((request, response) => {
  let rawBody = "";

  request.on("data", (chunk) => {
    rawBody += chunk;
  });

  request.on("end", () => {
    const send = (status, body) => {
      response.writeHead(status, { "content-type": "application/json" });
      response.end(JSON.stringify(body));
    };

    if (request.method !== "POST") {
      return send(501, { Message: "This mock does not model that request." });
    }

    if (request.url === "/__reset") {
      lastPayment = null;
      return send(200, { status: "reset" });
    }

    if (!request.headers.va || !request.headers.signature || !request.headers.timestamp) {
      return send(400, { Status: 400, Message: "Missing iPaymu authentication headers." });
    }

    let payload;
    try {
      payload = JSON.parse(rawBody);
    } catch {
      return send(400, { Status: 400, Message: "Invalid JSON body." });
    }

    if (request.url === "/api/v2/payment") {
      if (
        !Array.isArray(payload.product)
        || !Array.isArray(payload.qty)
        || !Array.isArray(payload.price)
        || !payload.referenceId
        || !payload.buyerName
        || !payload.buyerEmail
      ) {
        return send(501, { Message: "The mock does not model this payment request shape." });
      }

      const amount = payload.qty.reduce((total, quantity, index) => {
        return total + Number(quantity) * Number(payload.price[index]);
      }, 0);

      lastPayment = { amount, referenceId: payload.referenceId };

      return send(200, {
        Status: 200,
        Success: true,
        Message: "success",
        Data: {
          SessionID: "mock-session-123",
          Url: "https://sandbox.ipaymu.com/mock-checkout/mock-session-123",
        },
      });
    }

    if (request.url === "/api/v2/transaction" && payload.transactionId === "mock-transaction-123") {
      if (!lastPayment) {
        return send(404, { Status: 404, Message: "Transaction not found." });
      }

      return send(200, {
        Status: 200,
        Success: true,
        Message: "success",
        Data: {
          TransactionId: "mock-transaction-123",
          Status: 1,
          Amount: lastPayment.amount,
          ReferenceId: lastPayment.referenceId,
        },
      });
    }

    return send(501, { Message: "This mock does not model that request." });
  });
});

server.listen(process.env.PORT);
