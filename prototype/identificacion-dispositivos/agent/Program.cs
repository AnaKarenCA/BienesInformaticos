using System.Net;
using System.Net.Http.Json;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Security.Cryptography;
using System.Security.Cryptography.X509Certificates;
using System.Text;
using System.Text.Json;

// Prototipo de laboratorio: no instala un servicio, no hace descubrimiento de
// red y sólo examina adaptadores locales mediante APIs oficiales de .NET.
if (args.Length == 0 || args[0] != "report")
{
    Console.Error.WriteLine("Uso: report --server https://host --device DEV-UUID --certificate-thumbprint HUELLA");
    return 2;
}

var options = ReadOptions(args.Skip(1).ToArray());
if (!Uri.TryCreate(Get(options, "server"), UriKind.Absolute, out var server) || server.Scheme != Uri.UriSchemeHttps)
    throw new ArgumentException("El servidor de laboratorio debe usar HTTPS.");
var deviceId = Get(options, "device");
var thumbprint = NormalizeThumbprint(Get(options, "certificate-thumbprint"));
var certificate = FindCertificate(thumbprint) ?? throw new InvalidOperationException("No se encontró el certificado de prueba con clave privada.");
if (!certificate.HasPrivateKey) throw new InvalidOperationException("El certificado no tiene clave privada disponible.");

var adapter = FindAdapterFor(server.Host, server.Port);
var payload = new DeviceReport(
    deviceId,
    Guid.NewGuid().ToString(),
    DateTimeOffset.UtcNow,
    adapter?.Mac,
    adapter?.Name,
    adapter?.Type,
    adapter?.MacType ?? "AUSENTE",
    options.GetValueOrDefault("challenge-id"),
    options.GetValueOrDefault("challenge-nonce"));
var canonical = JsonSerializer.Serialize(payload);
var signature = Convert.ToBase64String(Sign(certificate, Encoding.UTF8.GetBytes(canonical)));

using var handler = new HttpClientHandler();
handler.ClientCertificates.Add(certificate);
using var client = new HttpClient(handler) { BaseAddress = server, Timeout = TimeSpan.FromSeconds(15) };
var response = await client.PostAsJsonAsync("/laboratorio/dispositivos/reporte", new SignedReport(canonical, signature));
Console.WriteLine($"HTTP {(int)response.StatusCode}: {await response.Content.ReadAsStringAsync()}");
return response.IsSuccessStatusCode ? 0 : 1;

static Dictionary<string, string> ReadOptions(string[] args)
{
    var values = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
    for (var i = 0; i < args.Length; i += 2)
    {
        if (!args[i].StartsWith("--") || i + 1 >= args.Length) throw new ArgumentException("Parámetro incompleto.");
        values[args[i][2..]] = args[i + 1];
    }
    return values;
}
static string Get(Dictionary<string, string> options, string key) => options.TryGetValue(key, out var value) && !String.IsNullOrWhiteSpace(value) ? value : throw new ArgumentException($"Falta --{key}.");
static string NormalizeThumbprint(string value) => value.Replace(" ", String.Empty).ToUpperInvariant();
static X509Certificate2? FindCertificate(string thumbprint) => new X509Store(StoreName.My, StoreLocation.CurrentUser).OpenAndFind(thumbprint);
static byte[] Sign(X509Certificate2 certificate, byte[] data)
{
    using var rsa = certificate.GetRSAPrivateKey();
    if (rsa is null) throw new InvalidOperationException("El certificado no contiene una clave RSA.");
    return rsa.SignData(data, HashAlgorithmName.SHA256, RSASignaturePadding.Pkcs1);
}
static AdapterInfo? FindAdapterFor(string host, int port)
{
    var addresses = Dns.GetHostAddresses(host).Where(x => x.AddressFamily is AddressFamily.InterNetwork or AddressFamily.InterNetworkV6).ToArray();
    foreach (var destination in addresses)
    {
        using var socket = new Socket(destination.AddressFamily, SocketType.Dgram, ProtocolType.Udp);
        try
        {
            socket.Connect(new IPEndPoint(destination, port));
            var local = ((IPEndPoint)socket.LocalEndPoint!).Address;
            var network = NetworkInterface.GetAllNetworkInterfaces().FirstOrDefault(n => n.OperationalStatus == OperationalStatus.Up && n.GetIPProperties().UnicastAddresses.Any(u => u.Address.Equals(local)));
            if (network is not null) return ToAdapterInfo(network);
        }
        catch (SocketException) { /* Probar la siguiente dirección; no se envían paquetes UDP. */ }
    }
    return null;
}
static AdapterInfo ToAdapterInfo(NetworkInterface network)
{
    var bytes = network.GetPhysicalAddress().GetAddressBytes();
    var mac = bytes.Length == 6 ? String.Join(':', bytes.Select(x => x.ToString("X2"))) : null;
    var locallyAdministered = bytes.Length > 0 && (bytes[0] & 0x02) == 0x02;
    return new AdapterInfo(mac, network.Name, network.NetworkInterfaceType.ToString(), mac is null ? "AUSENTE" : locallyAdministered ? "LOCALMENTE_ADMINISTRADA" : "FISICA");
}

sealed record DeviceReport(string DeviceId, string RequestId, DateTimeOffset ObservedAtUtc, string? Mac, string? InterfaceName, string? InterfaceType, string MacType, string? ChallengeId, string? ChallengeNonce);
sealed record SignedReport(string CanonicalPayload, string Signature);
sealed record AdapterInfo(string? Mac, string Name, string Type, string MacType);

static class CertificateStoreExtensions
{
    public static X509Certificate2? OpenAndFind(this X509Store store, string thumbprint)
    {
        store.Open(OpenFlags.ReadOnly | OpenFlags.OpenExistingOnly);
        return store.Certificates.Find(X509FindType.FindByThumbprint, thumbprint, false).OfType<X509Certificate2>().FirstOrDefault();
    }
}
